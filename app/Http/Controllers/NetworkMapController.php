<?php

namespace App\Http\Controllers;

use App\Models\NetworkNode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NetworkMapController extends Controller
{
    public function index()
    {
        $totalNodes = NetworkNode::count();
        $byType     = NetworkNode::select('type', DB::raw('count(*) as cnt'))
                        ->groupBy('type')->pluck('cnt', 'type');

        return view('network.map', compact('totalNodes', 'byType'));
    }

    /** JSON endpoint consumed by Leaflet. */
    public function nodes()
    {
        $nodes = NetworkNode::with('parent:id,name,type')->get();

        return response()->json($nodes->map(fn($n) => [
            'id'       => $n->id,
            'name'     => $n->name,
            'type'     => $n->type,
            'label'    => $n->typeLabel(),
            'lat'      => $n->lat,
            'lng'      => $n->lng,
            'address'  => $n->address,
            'notes'    => $n->notes,
            'is_active'=> $n->is_active,
            'parent'   => $n->parent ? $n->parent->name : null,
            'edit_url' => route('network.edit', $n),
        ]));
    }

    public function create(Request $request)
    {
        $lat     = $request->query('lat');
        $lng     = $request->query('lng');
        $parents = NetworkNode::orderBy('type')->orderBy('name')->get(['id', 'name', 'type']);
        return view('network.form', compact('lat', 'lng', 'parents'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        NetworkNode::create($data);
        return redirect()->route('network.map')->with('ok', 'Node ditambahkan.');
    }

    public function edit(NetworkNode $node)
    {
        $parents = NetworkNode::where('id', '!=', $node->id)
            ->orderBy('type')->orderBy('name')->get(['id', 'name', 'type']);
        return view('network.form', compact('node', 'parents'));
    }

    public function update(Request $request, NetworkNode $node)
    {
        $node->update($this->validated($request));
        return redirect()->route('network.map')->with('ok', 'Node diperbarui.');
    }

    public function destroy(NetworkNode $node)
    {
        $node->delete();
        return redirect()->route('network.map')->with('ok', 'Node dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'          => 'required|string|max:150',
            'type'          => 'required|in:olt,odc,odp,tower,customer,other',
            'lat'           => 'nullable|numeric|between:-90,90',
            'lng'           => 'nullable|numeric|between:-180,180',
            'address'       => 'nullable|string|max:300',
            'parent_id'     => 'nullable|exists:network_nodes,id',
            'router_session'=> 'nullable|string|max:20',
            'ppp_username'  => 'nullable|string|max:100',
            'notes'         => 'nullable|string|max:1000',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
