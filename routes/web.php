<?php

use App\Http\Controllers\EnvioResumoImpressaoController;
use App\Http\Controllers\LoaHistoricaImpressaoController;
use App\Http\Controllers\LoaRecenteImpressaoController;
use App\Http\Controllers\ObrasImpressaoController;
use App\Models\Orcamento;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        if (auth()->user()->hasRole('admin')) {
            return redirect()->route('admin.dashboard');
        }

        if (auth()->user()->hasRole('obras')) {
            return redirect()->route('obras.dashboard');
        }

        return redirect()->route('usuario.dashboard');
    })->name('dashboard');

    Route::view('profile', 'profile')->name('profile');
});

// Rotas do administrador
Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('dashboard', 'admin.dashboard')->name('dashboard');
    Route::view('usuarios', 'admin.usuarios')->name('usuarios');
    Route::view('orcamento/novo', 'admin.orcamento.novo')->name('orcamento.novo');
    Route::get('orcamento/{orcamento}/receitas', fn (Orcamento $orcamento) => view('admin.orcamento.receitas', ['orcamentoId' => $orcamento->id]))
        ->name('orcamento.receitas');
    Route::middleware('orcamento.editavel')->group(function (): void {
        Route::get('orcamento/{orcamento}/parametrizacao', fn (Orcamento $orcamento) => view('admin.orcamento.parametrizacao', ['orcamentoId' => $orcamento->id]))
            ->name('orcamento.parametrizacao');
        Route::get('orcamento/{orcamento}/cortes', fn (Orcamento $orcamento) => view('admin.orcamento.cortes', ['orcamentoId' => $orcamento->id]))
            ->name('orcamento.cortes');
    });
    Route::view('relatorios', 'admin.relatorios')->name('relatorios');
    Route::view('loas-recentes', 'admin.loas-recentes')->name('loas-recentes');
    Route::get('loas-recentes/imprimir', [LoaRecenteImpressaoController::class, 'admin'])->name('loas-recentes.imprimir');
    Route::view('loa-historica/importar', 'admin.loa-historica.importar')->name('loa-historica.importar');
    Route::view('loa-historica/consultar', 'admin.loa-historica.consultar')->name('loa-historica.consultar');
    Route::get('loa-historica/imprimir', [LoaHistoricaImpressaoController::class, 'admin'])->name('loa-historica.imprimir');
});

// Rotas do usuário (secretarias)
Route::middleware(['auth', 'verified', 'role:usuario'])->prefix('usuario')->name('usuario.')->group(function () {
    Route::view('dashboard', 'usuario.dashboard')->name('dashboard');
    Route::view('loa/{orcamento}/preencher', 'usuario.loa.preencher')->name('loa.preencher');
    Route::view('loa/{orcamento}/metas-acoes', 'usuario.loa.metas-acoes')->name('loa.metas-acoes');
    Route::view('loa/{orcamento}/enviar', 'usuario.loa.enviar')->name('loa.enviar');
    Route::get('loa/{orcamento}/imprimir-fundos', [EnvioResumoImpressaoController::class, 'usuario'])->name('loa.imprimir-fundos');
    Route::view('relatorios', 'usuario.relatorios')->name('relatorios');
    Route::view('loas-recentes', 'usuario.loas-recentes')->name('loas-recentes');
    Route::get('loas-recentes/imprimir', [LoaRecenteImpressaoController::class, 'usuario'])->name('loas-recentes.imprimir');
    Route::view('loa-historica', 'usuario.loa-historica')->name('loa-historica');
    Route::get('loa-historica/imprimir', [LoaHistoricaImpressaoController::class, 'usuario'])->name('loa-historica.imprimir');
});

// Rotas do setor de Obras (painel consolidado somente-leitura)
Route::middleware(['auth', 'verified', 'role:obras'])->prefix('obras')->name('obras.')->group(function () {
    Route::view('dashboard', 'obras.dashboard')->name('dashboard');
    Route::view('cortes', 'obras.cortes')->name('cortes');
    Route::get('imprimir', [ObrasImpressaoController::class, 'imprimir'])->name('imprimir');
});

require __DIR__.'/auth.php';
