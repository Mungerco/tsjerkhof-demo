<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organisaties', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 40)->unique();
            $t->string('naam');
            $t->json('instellingen');
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_platformbeheerder')->default(false);
            $t->string('password')->nullable()->change();
        });

        Schema::create('lidmaatschappen', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('organisatie_id')->constrained('organisaties')->cascadeOnDelete();
            $t->string('rol', 20);
            $t->timestamps();
            $t->unique(['user_id', 'organisatie_id']);
        });

        Schema::create('plekken', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organisatie_id')->constrained('organisaties')->cascadeOnDelete();
            $t->string('code', 20);
            $t->string('zijde', 2);
            $t->string('rij', 20);
            $t->unsignedSmallInteger('nummer');
            $t->unsignedSmallInteger('kolom')->default(0);
            $t->unsignedTinyInteger('deel')->default(1);
            $t->unsignedTinyInteger('delen')->default(1);
            $t->string('soort', 20)->default('graf');
            $t->boolean('niet_uitgeven')->default(false);
            $t->boolean('vervallen')->default(false);
            $t->boolean('zerk')->default(false);
            $t->string('monument_type')->nullable();
            $t->string('materiaal')->nullable();
            $t->string('staat')->nullable();
            $t->timestamps();
            $t->unique(['organisatie_id', 'code']);
        });

        Schema::create('rechthebbenden', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organisatie_id')->constrained('organisaties')->cascadeOnDelete();
            $t->string('naam');
            $t->string('adres')->nullable();
            $t->string('postcode', 10)->nullable();
            $t->string('plaats')->nullable();
            $t->string('email')->nullable();
            $t->string('telefoon', 30)->nullable();
            $t->timestamps();
        });

        Schema::create('grafrechten', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organisatie_id')->constrained('organisaties')->cascadeOnDelete();
            $t->foreignId('plek_id')->constrained('plekken')->cascadeOnDelete();
            $t->foreignId('rechthebbende_id')->nullable()->constrained('rechthebbenden')->nullOnDelete();
            $t->date('begin');
            $t->date('eind');
            $t->boolean('lopend')->default(true);
            // Gelijk aan plek_id zolang het recht lopend is: dwingt één lopend recht per plek af.
            $t->unsignedBigInteger('lopend_plek_id')->nullable()->unique();
            $t->boolean('vervallen')->default(false);
            $t->boolean('overeenkomst')->default(false);
            $t->unsignedSmallInteger('betaald_tm')->nullable();
            $t->string('verlenging_status', 30)->nullable();
            $t->timestamps();
        });

        Schema::create('overledenen', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organisatie_id')->constrained('organisaties')->cascadeOnDelete();
            $t->foreignId('plek_id')->constrained('plekken')->cascadeOnDelete();
            $t->string('naam');
            $t->date('geboren')->nullable();
            $t->date('overleden')->nullable();
            $t->date('bijgezet')->nullable();
            $t->timestamps();
        });

        Schema::create('afkopen', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organisatie_id')->constrained('organisaties')->cascadeOnDelete();
            $t->foreignId('plek_id')->constrained('plekken')->cascadeOnDelete();
            $t->string('soort', 20);
            $t->integer('bedrag');
            $t->date('ontvangen_op');
            $t->unsignedSmallInteger('ingangsjaar');
            $t->unsignedTinyInteger('looptijd');
            $t->timestamps();
        });

        Schema::create('notas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organisatie_id')->constrained('organisaties')->cascadeOnDelete();
            $t->foreignId('grafrecht_id')->constrained('grafrechten')->cascadeOnDelete();
            $t->string('soort', 20);
            $t->unsignedSmallInteger('jaar');
            $t->string('status', 20)->default('concept');
            $t->date('datum');
            $t->date('verzonden_op')->nullable();
            $t->date('betaald_op')->nullable();
            $t->timestamps();
            $t->index(['grafrecht_id', 'soort', 'jaar']);
        });

        Schema::create('nota_regels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('nota_id')->constrained('notas')->cascadeOnDelete();
            $t->string('omschrijving');
            $t->integer('bedrag');
            $t->timestamps();
        });

        Schema::create('documenten', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organisatie_id')->constrained('organisaties')->cascadeOnDelete();
            $t->foreignId('plek_id')->constrained('plekken')->cascadeOnDelete();
            $t->foreignId('grafrecht_id')->nullable()->constrained('grafrechten')->nullOnDelete();
            $t->string('bestandsnaam');
            $t->string('pad');
            $t->timestamps();
        });

        Schema::create('notities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organisatie_id')->constrained('organisaties')->cascadeOnDelete();
            $t->foreignId('plek_id')->constrained('plekken')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('tekst');
            $t->timestamps();
        });

        Schema::create('wijzigingslog', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organisatie_id')->nullable()->constrained('organisaties')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('model', 40);
            $t->unsignedBigInteger('model_id')->nullable();
            $t->string('actie', 20);
            $t->json('oud')->nullable();
            $t->json('nieuw')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['organisatie_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['wijzigingslog', 'notities', 'documenten', 'nota_regels', 'notas', 'afkopen', 'overledenen', 'grafrechten', 'rechthebbenden', 'plekken', 'lidmaatschappen', 'organisaties'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_platformbeheerder'));
    }
};
