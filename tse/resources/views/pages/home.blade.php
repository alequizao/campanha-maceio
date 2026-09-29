@extends('layouts.app')
@section('title', 'Publish Resultados')

@section('content')
<section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-wide text-brand-700 font-semibold">Eleição em curso</p>
                <h1 class="text-2xl font-bold text-slate-900 mt-1" v-text="electionName">Carregando…</h1>
                <p class="text-sm text-slate-600 mt-1">Atualização automática a cada 30s. Última: <strong v-text="lastUpdate"></strong></p>
            </div>
            <div class="text-right">
                <div class="text-3xl font-bold text-brand-700" v-text="percentLabel"></div>
                <div class="text-xs text-slate-500">apurado</div>
            </div>
        </div>
        <div class="mt-4">
            <div class="h-3 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-3 bg-gradient-to-r from-brand-500 to-brand-700 transition-all duration-700"
                     :style="`width:${percent}%`"></div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <p class="text-xs uppercase tracking-wide text-slate-500 font-semibold">Cargo em destaque</p>
        <select v-model="officeCode" @change="loadResults"
                class="mt-2 w-full rounded-lg border-slate-200 bg-slate-50 px-3 py-2 text-sm">
            <option value="1">Presidente</option>
            <option value="3">Governador</option>
            <option value="5">Senador</option>
            <option value="6">Deputado Federal</option>
            <option value="7">Deputado Estadual</option>
            <option value="11">Prefeito</option>
            <option value="13">Vereador</option>
        </select>
        <select v-model="scope" @change="loadResults"
                class="mt-2 w-full rounded-lg border-slate-200 bg-slate-50 px-3 py-2 text-sm">
            <option value="federal">Nacional</option>
            <option value="state">Por estado</option>
            <option value="city">Por município</option>
        </select>
    </div>
</section>

<section class="mt-6 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="font-semibold text-slate-900">Ranking de candidatos</h2>
        <span class="text-xs text-slate-500">Top 10</span>
    </div>
    <div class="space-y-3">
        <article v-for="(c,i) in top" :key="c.candidate_id"
                 class="flex items-center gap-4 p-3 rounded-xl hover:bg-slate-50 transition border border-slate-100">
            <div class="text-slate-400 font-mono w-6 text-right" v-text="i+1"></div>
            <img :src="c.candidate?.photo_url || '/images/avatar-placeholder.svg'"
                 :alt="c.candidate?.ballot_name"
                 class="w-12 h-12 rounded-full object-cover bg-slate-100" loading="lazy">
            <div class="flex-1 min-w-0">
                <div class="font-medium text-slate-900 truncate" v-text="c.candidate?.ballot_name"></div>
                <div class="text-xs text-slate-500">
                    <span v-text="c.candidate?.party?.abbreviation"></span> ·
                    <span v-text="c.candidate?.number"></span>
                </div>
            </div>
            <div class="text-right">
                <div class="font-bold text-slate-900 tabular-nums" v-text="formatNumber(c.nominal_votes)"></div>
                <div class="text-[10px] text-slate-500">votos</div>
            </div>
            <span v-if="c.candidate?.is_elected"
                  class="text-[10px] font-bold uppercase bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full">
                eleito
            </span>
        </article>
        <div v-if="!top.length" class="text-center text-slate-400 py-10 text-sm">
            Aguardando dados…
        </div>
    </div>
</section>

<section class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
    @foreach (['Comparecimento'=>'attended','Abstenção'=>'abstentions','Votos Brancos'=>'blank_votes'] as $label => $key)
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
            <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold">{{ $label }}</div>
            <div class="text-2xl font-bold text-slate-900 mt-1 tabular-nums" data-stat="{{ $key }}">—</div>
        </div>
    @endforeach
</section>
@endsection

@section('scripts')
<script>
new Vue({
    el: '#app',
    data: {
        electionName: 'Carregando…',
        percent: 0,
        scope:   'federal',
        officeCode: '1',
        top:     [],
        lastUpdate: '—',
    },
    computed: {
        percentLabel() { return (this.percent || 0).toFixed(2).replace('.', ',') + '%'; }
    },
    methods: {
        formatNumber(n) { return new Intl.NumberFormat('pt-BR').format(n || 0); },

        async loadElection() {
            const { data } = await axios.get('/api/elections', { params: { active: 1, per_page: 1 } });
            const e = data.data?.[0];
            if (e) {
                this.electionName = e.name;
                this.electionId = e.id;
            }
        },

        async loadResults() {
            const { data } = await axios.get('/api/results', {
                params: { scope: this.scope, office: this.officeCode, election_id: this.electionId }
            });
            this.top = (data.candidates || []).slice(0, 10);
            this.percent = data.aggregate?.percent_processed || 0;
            this.lastUpdate = new Date().toLocaleTimeString('pt-BR');

            // Stats cards
            const a = data.aggregate || {};
            document.querySelector('[data-stat=attended]').textContent     = this.formatNumber(a.attended);
            document.querySelector('[data-stat=abstentions]').textContent  = this.formatNumber(a.abstentions);
            document.querySelector('[data-stat=blank_votes]').textContent  = this.formatNumber(a.blank_votes);
        },

        subscribe() {
            if (!window.Echo) return;
            window.Echo.channel('results').listen('.ResultsUpdated', (e) => {
                if (String(e.scope) === this.scope) this.loadResults();
            });
        },
    },
    async mounted() {
        await this.loadElection();
        await this.loadResults();
        this.subscribe();
        setInterval(() => this.loadResults(), 30000);
    }
});
</script>
@endsection
