<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVotesAndAudits extends Migration
{
    public function up(): void
    {
        // Totais agregados (escopo: federal, estado, ou cidade)
        Schema::create('vote_totals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('election_id')->constrained()->cascadeOnDelete();
            $t->foreignId('election_round_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('office_id')->constrained();
            $t->enum('scope', ['federal','state','city']);
            $t->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('candidate_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('nominal_votes')->default(0);
            $t->unsignedBigInteger('legend_votes')->default(0);
            $t->unsignedBigInteger('valid_votes')->default(0);
            $t->unsignedBigInteger('null_votes')->default(0);
            $t->unsignedBigInteger('blank_votes')->default(0);
            $t->unsignedBigInteger('total_votes')->default(0);
            $t->unsignedBigInteger('eligible_voters')->default(0);
            $t->unsignedBigInteger('attended')->default(0);
            $t->unsignedBigInteger('abstentions')->default(0);
            $t->decimal('percent_processed', 5, 2)->default(0);
            $t->decimal('percent_attended', 5, 2)->default(0);
            $t->unsignedInteger('sections_total')->default(0);
            $t->unsignedInteger('sections_processed')->default(0);
            $t->timestamp('snapshot_at')->nullable();
            $t->timestamps();

            $t->index(['election_id','office_id','scope'], 'vt_main_idx');
            $t->index(['scope','state_id','office_id'], 'vt_state_idx');
            $t->index(['scope','city_id','office_id'], 'vt_city_idx');
            $t->index(['candidate_id','office_id'], 'vt_candidate_idx');
            $t->unique(['election_id','election_round_id','office_id','scope','state_id','city_id','candidate_id'], 'vt_unique_idx');
        });

        // Votos por seção (granular)
        Schema::create('section_votes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('section_id')->constrained()->cascadeOnDelete();
            $t->foreignId('election_round_id')->constrained()->cascadeOnDelete();
            $t->foreignId('office_id')->constrained();
            $t->foreignId('candidate_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('votes')->default(0);
            $t->enum('vote_type', ['nominal','legend','null','blank'])->default('nominal');
            $t->timestamps();
            $t->index(['section_id','office_id'], 'sv_section_office_idx');
            $t->index(['candidate_id'], 'sv_candidate_idx');
            $t->unique(['section_id','election_round_id','office_id','candidate_id','vote_type'], 'sv_unique_idx');
        });

        // Votos por urna (boletim de urna)
        Schema::create('ballot_box_votes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ballot_box_id')->constrained()->cascadeOnDelete();
            $t->foreignId('office_id')->constrained();
            $t->foreignId('candidate_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('votes')->default(0);
            $t->enum('vote_type', ['nominal','legend','null','blank'])->default('nominal');
            $t->timestamps();
            $t->index(['ballot_box_id','office_id'], 'bbv_box_office_idx');
        });

        // Auditoria
        Schema::create('audits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('election_id')->nullable()->constrained()->nullOnDelete();
            $t->string('object_type', 80);
            $t->unsignedBigInteger('object_id')->nullable();
            $t->string('action', 80);
            $t->json('payload')->nullable();
            $t->string('hash', 128)->nullable();
            $t->ipAddress('ip')->nullable();
            $t->timestamps();
            $t->index(['object_type','object_id']);
        });

        // Logs do coletor
        Schema::create('collection_logs', function (Blueprint $t) {
            $t->id();
            $t->string('endpoint', 500);
            $t->string('scope', 50)->nullable();
            $t->unsignedSmallInteger('status_code')->nullable();
            $t->unsignedInteger('payload_bytes')->default(0);
            $t->unsignedInteger('duration_ms')->default(0);
            $t->boolean('success')->default(false);
            $t->text('error')->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
            $t->index(['scope','success','processed_at']);
        });

        // Updates: cada atualização recebida (para realtime broadcast)
        Schema::create('result_updates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('election_id')->constrained()->cascadeOnDelete();
            $t->foreignId('office_id')->constrained();
            $t->enum('scope', ['federal','state','city']);
            $t->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('percent_processed', 5, 2)->default(0);
            $t->json('summary')->nullable();
            $t->timestamp('snapshot_at');
            $t->timestamps();
            $t->index(['election_id','office_id','scope','snapshot_at'], 'ru_main_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('result_updates');
        Schema::dropIfExists('collection_logs');
        Schema::dropIfExists('audits');
        Schema::dropIfExists('ballot_box_votes');
        Schema::dropIfExists('section_votes');
        Schema::dropIfExists('vote_totals');
    }
}
