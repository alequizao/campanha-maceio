@extends('layouts.app')
@section('title','Auditoria')
@section('content')
<h1 class="text-2xl font-bold text-slate-900 mb-6">Auditoria do coletor</h1>
<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
            <tr>
                <th class="text-left px-4 py-2">Quando</th>
                <th class="text-left px-4 py-2">Endpoint</th>
                <th class="text-left px-4 py-2">Escopo</th>
                <th class="text-right px-4 py-2">Status</th>
                <th class="text-right px-4 py-2">Bytes</th>
                <th class="text-right px-4 py-2">ms</th>
            </tr>
        </thead>
        <tbody id="logs"></tbody>
    </table>
</div>

<script>
async function load() {
    const { data } = await axios.get('/api/audits/logs', { params:{ per_page: 50 }});
    document.getElementById('logs').innerHTML = data.data.map(l => `
        <tr class="border-t border-slate-100">
            <td class="px-4 py-2 text-slate-500 whitespace-nowrap">${new Date(l.processed_at).toLocaleTimeString('pt-BR')}</td>
            <td class="px-4 py-2 truncate max-w-md text-slate-700" title="${l.endpoint}">${l.endpoint}</td>
            <td class="px-4 py-2 text-slate-500">${l.scope || ''}</td>
            <td class="px-4 py-2 text-right">
              <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold
                ${l.success ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'}">${l.status_code || '—'}</span>
            </td>
            <td class="px-4 py-2 text-right tabular-nums">${(l.payload_bytes || 0).toLocaleString('pt-BR')}</td>
            <td class="px-4 py-2 text-right tabular-nums">${l.duration_ms}</td>
        </tr>
    `).join('');
}
load();
setInterval(load, 10000);
</script>
@endsection
