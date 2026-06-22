<?php

namespace App\Services;

/**
 * Builds the MikroTik hotspot user-profile `on-login` script and the expiry
 * "monitor" scheduler `on-event` (bgservice), ported VERBATIM from the legacy
 * Mikhmon hotspot/adduserprofile.php + userprofilebyname.php.
 *
 * These strings are byte-sensitive (RouterOS parses fixed character positions in
 * the user comment), so they are reproduced exactly. Only PHP variable
 * interpolation differs from the original.
 */
class HotspotProfileScript
{
    /**
     * @param  string $name      profile name (spaces already replaced by '-')
     * @param  string $expmode   one of: 0|rem|ntf|remc|ntfc
     * @param  string $price     numeric string (caller passes "0" if empty)
     * @param  string $sprice    selling price (caller passes "0" if empty)
     * @param  string $validity  e.g. "30d"
     * @param  string $getlock   raw "Enable" | "Disable"
     * @return array{on_login:string, bgservice:string, mode:string}
     */
    public static function build(string $name, string $expmode, string $price, string $sprice, string $validity, string $getlock): array
    {
        $lock = ($getlock === 'Enable')
            ? '; [:local mac $"mac-address"; /ip hotspot user set mac-address=$mac [find where name=$user]]'
            : '';

        $record = '; :local mac $"mac-address"; :local time [/system clock get time ]; /system script add name="$date-|-$time-|-$user-|-' . $price . '-|-$address-|-$mac-|-' . $validity . '-|-' . $name . '-|-$comment" owner="$month$year" source=$date comment=mikhmon';

        $onlogin = ':put (",' . $expmode . ',' . $price . ',' . $validity . ',' . $sprice . ',,' . $getlock . ',"); {:local date [ /system clock get date ];:local year [ :pick $date 7 11 ];:local month [ :pick $date 0 3 ];:local comment [ /ip hotspot user get [/ip hotspot user find where name="$user"] comment]; :local ucode [:pic $comment 0 2]; :if ($ucode = "vc" or $ucode = "up" or $comment = "") do={ /sys sch add name="$user" disable=no start-date=$date interval="' . $validity . '"; :delay 2s; :local exp [ /sys sch get [ /sys sch find where name="$user" ] next-run]; :local getxp [len $exp]; :if ($getxp = 15) do={ :local d [:pic $exp 0 6]; :local t [:pic $exp 7 16]; :local s ("/"); :local exp ("$d$s$year $t"); /ip hotspot user set comment=$exp [find where name="$user"];}; :if ($getxp = 8) do={ /ip hotspot user set comment="$date $exp" [find where name="$user"];}; :if ($getxp > 15) do={ /ip hotspot user set comment=$exp [find where name="$user"];}; /sys sch remove [find where name="$user"]';

        $mode = '';
        if ($expmode === 'rem') {
            $onlogin = $onlogin . $lock . '}}';
            $mode = 'remove';
        } elseif ($expmode === 'ntf') {
            $onlogin = $onlogin . $lock . '}}';
            $mode = 'set limit-uptime=1s';
        } elseif ($expmode === 'remc') {
            $onlogin = $onlogin . $record . $lock . '}}';
            $mode = 'remove';
        } elseif ($expmode === 'ntfc') {
            $onlogin = $onlogin . $record . $lock . '}}';
            $mode = 'set limit-uptime=1s';
        } elseif ($expmode === '0' && $price !== '') {
            $onlogin = ':put (",,' . $price . ',,,noexp,' . $getlock . ',")' . $lock;
        } else {
            $onlogin = '';
        }

        $bgservice = ':local dateint do={:local montharray ( "jan","feb","mar","apr","may","jun","jul","aug","sep","oct","nov","dec" );:local days [ :pick $d 4 6 ];:local month [ :pick $d 0 3 ];:local year [ :pick $d 7 11 ];:local monthint ([ :find $montharray $month]);:local month ($monthint + 1);:if ( [len $month] = 1) do={:local zero ("0");:return [:tonum ("$year$zero$month$days")];} else={:return [:tonum ("$year$month$days")];}}; :local timeint do={ :local hours [ :pick $t 0 2 ]; :local minutes [ :pick $t 3 5 ]; :return ($hours * 60 + $minutes) ; }; :local date [ /system clock get date ]; :local time [ /system clock get time ]; :local today [$dateint d=$date] ; :local curtime [$timeint t=$time] ; :foreach i in [ /ip hotspot user find where profile="' . $name . '" ] do={ :local comment [ /ip hotspot user get $i comment]; :local name [ /ip hotspot user get $i name]; :local gettime [:pic $comment 12 20]; :if ([:pic $comment 3] = "/" and [:pic $comment 6] = "/") do={:local expd [$dateint d=$comment] ; :local expt [$timeint t=$gettime] ; :if (($expd < $today and $expt < $curtime) or ($expd < $today and $expt > $curtime) or ($expd = $today and $expt < $curtime)) do={ [ /ip hotspot user ' . $mode . ' $i ]; [ /ip hotspot active remove [find where user=$name] ];}}}';

        return ['on_login' => $onlogin, 'bgservice' => $bgservice, 'mode' => $mode];
    }

    /** Random monitor scheduler start-time, matching legacy "0X:YY:ZZ". */
    public static function randStartTime(): string
    {
        return '0' . rand(1, 5) . ':' . rand(10, 59) . ':' . rand(10, 59);
    }

    /** Random monitor scheduler interval, matching legacy "00:02:ZZ". */
    public static function randInterval(): string
    {
        return '00:02:' . rand(10, 59);
    }

    /** Parse fields back out of a stored on-login string (for the edit form). */
    public static function parse(string $onLogin): array
    {
        $parts = explode(',', $onLogin);
        $expmode = $parts[1] ?? '0';
        $price   = $parts[2] ?? '';
        $validity = $parts[3] ?? '';
        $sprice  = $parts[4] ?? '';
        $lock    = $parts[6] ?? '';

        if (! in_array($expmode, ['rem', 'ntf', 'remc', 'ntfc'], true)) {
            $expmode = '0';
        }
        return [
            'expmode'  => $expmode,
            'price'    => $price === '0' ? '' : $price,
            'sprice'   => $sprice === '0' ? '' : $sprice,
            'validity' => $validity,
            'lock'     => $lock === '' ? 'Disable' : $lock,
        ];
    }
}
