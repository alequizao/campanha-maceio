@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    @foreach([
        ['label'=>'Eleitores aptos',    'key'=>'eligible_voters', 'tone'=>'slate'],
        ['label'=>'Comparecimento',     'key'=>'attended',        'tone'=>'emerald'],
        ['label'=>'Abstenção',          'key'=>'abstentions',     'tone'=>'amber'],
        ['label'=>'% apurado',          'key'=>'percent_processed','tone'=>'brand', 'pct'=>true],
    ] as $stat)
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold">{{ $stat['label'] }}</div>
            <div class="text-3xl font-bold text-slate-900 mt-1 tabular-nums"
                 data-stat="{{ $stat['key'] }}" data-pct="{{ $stat['pct'] ?? 0 }}">—</div>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h3 class="font-semibold text-slate-900 mb-3">Apuração ao longo do dia</h3>
        <canvas id="chart-progress" height="120"></canvas>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h3 class="font-semibold text-slate-900 mb-3">Distribuição de votos por partido</h3>
        <canvas id="chart-parties" height="120"></canvas>
    </div>
</div>
@endsection

@section('scripts')
<script>
async function load() {
    const { data } = await axios.get('/api/analytics');
    const a = data.national?.summary || data.national || {};
    const fmt = (n) => new Intl.NumberFormat('pt-BR').format(n || 0);
    for (const el of document.querySelectorAll('[data-stat]')) {
        const k = el.dataset.stat;
        el.textContent = el.dataset.pct === '1'
            ? ((a[k] || 0).toFixed(2).replace('.',',') + '%')
            : fmt(a[k]);
    }
}

const progressData = { labels: [], datasets: [{ label:'% apurado', data: [], borderColor:'#178444', backgroundColor:'rgba(31,157,85,.15)', tension:.3, fill:true }]};
const partiesData  = { labels: [], datasets: [{ label:'Votos', data: [], backgroundColor:'#1f9d55' }]};

new Chart(document.getElementById('chart-progress'), { type:'line', data: progressData, options:{ responsive:true, plugins:{legend:{display:false}}}});
new Chart(document.getElementById('chart-parties'),  { type:'bar',  data: partiesData,  options:{ responsive:true, plugins:{legend:{display:false}}}});

load();
setInterval(load, 30000);
</script>
@endsection
