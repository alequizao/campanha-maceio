<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePartiesAndCandidates extends Migration
{
    public function up(): void
    {
        Schema::create('offices', function (Blueprint $t) {
            $t->id();
            $t->string('tse_code', 8)->unique();   // 1=Presidente, 3=Governador, 5=Senador, 6=DepFederal, 7=DepEstadual, 11=Prefeito, 13=Vereador
            $t->string('name', 80);
            $t->enum('scope', ['federal','state','city'])->default('city');
            $t->unsignedSmallInteger('display_order')->default(99);
            $t->timestamps();
        });

        Schema::create('parties', function (Blueprint $t) {
            $t->id();
            $t->string('number', 4)->unique();
            $t->string('abbreviation', 30);
            $t->string('name', 200);
            $t->string('logo_url', 255)->nullable();
            $t->string('color', 9)->nullable();
            $t->timestamps();
            $t->index('abbreviation');
        });

        Schema::create('federations', function (Blueprint $t) {
            $t->id();
            $t->string('tse_code', 16)->unique();
            $t->string('name', 200);
            $t->timestamps();
        });

        Schema::create('federation_party', function (Blueprint $t) {
            $t->id();
            $t->foreignId('federation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('party_id')->constrained()->cascadeOnDelete();
            $t->unique(['federation_id','party_id']);
        });

        Schema::create('coalitions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('election_id')->constrained()->cascadeOnDelete();
            $t->foreignId('office_id')->constrained()->cascadeOnDelete();
            $t->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $t->string('tse_code', 16);
            $t->string('name', 255);
            $t->text('composition')->nullable();
            $t->timestamps();
            $t->unique(['election_id','office_id','state_id','city_id','tse_code'], 'coalitions_unique_idx');
        });

        Schema::create('candidates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('election_id')->constrained()->cascadeOnDelete();
            $t->foreignId('election_round_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('office_id')->constrained();
            $t->foreignId('party_id')->constrained();
            $t->foreignId('coalition_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $t->string('tse_code', 32);                    // SQ_CANDIDATO
            $t->string('number', 6);                       // 13, 22, 1010, etc.
            $t->string('legal_name', 200);
            $t->string('ballot_name', 200);
            $t->string('photo_url', 255)->nullable();
            $t->enum('gender', ['M','F','N'])->nullable();
            $t->date('birth_date')->nullable();
            $t->string('cpf', 14)->nullable();
            $t->string('voter_id', 16)->nullable();        // título de eleitor
            $t->string('occupation', 200)->nullable();
            $t->string('education', 100)->nullable();
            $t->enum('status', ['apto','inapto','renunciou','falecido','cassado','eleito','suplente','nao_eleito','2_turno'])->default('apto');
            $t->boolean('is_elected')->default(false);
            $t->timestamps();

            $t->unique(['election_id','tse_code']);
            $t->index(['office_id','state_id']);
            $t->index(['office_id','city_id']);
            $t->index(['number','office_id']);
            $t->index('is_elected');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidates');
        Schema::dropIfExists('coalitions');
        Schema::dropIfExists('federation_party');
        Schema::dropIfExists('federations');
        Schema::dropIfExists('parties');
        Schema::dropIfExists('offices');
    }
}
