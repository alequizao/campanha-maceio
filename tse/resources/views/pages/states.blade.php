@extends('layouts.app')
@section('title','Estados')
@section('content')
<h1 class="text-2xl font-bold text-slate-900 mb-6">Estados</h1>
<div id="state-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3"></div>

<script>
axios.get('/api/states').then(({data}) => {
    const grid = document.getElementById('state-grid');
    grid.innerHTML = data.map(s => `
        <a href="/estado/${s.uf}" class="bg-white border border-slate-200 rounded-xl p-4 hover:border-brand-500 hover:shadow-md transition">
            <div class="text-2xl font-bold text-brand-700">${s.uf}</div>
            <div class="text-xs text-slate-500">${s.name}</div>
            <div class="text-[10px] text-slate-400 mt-1">${s.region || ''}</div>
        </a>
    `).join('');
});
</script>
@endsection
