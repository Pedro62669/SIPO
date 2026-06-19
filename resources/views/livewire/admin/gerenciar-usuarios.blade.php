<div>
    <x-flash-messages />


    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-6">
        <div class="flex flex-col sm:flex-row gap-3 flex-1">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Buscar usuário..."
                class="w-full sm:max-w-xs rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
            <select wire:model.live="filtroUnidadeId"
                class="w-full sm:max-w-xs rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                <option value="">Todas as secretarias</option>
                @foreach ($unidades as $unidade)
                    <option value="{{ $unidade->id }}">{{ $unidade->codigo }} - {{ $unidade->descricao }}</option>
                @endforeach
            </select>
        </div>
        <button wire:click="openCreate"
            class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
            Novo Usuário
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nome</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Login</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Secretaria</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fundo</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Ações</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($users as $user)
                    <tr wire:key="user-row-{{ $user->id }}">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $user->name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $user->email ?: $user->username }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $user->is_principal ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $user->is_principal ? 'Principal' : 'Fundo' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $user->unidade ? $user->unidade->codigo.' - '.$user->unidade->descricao : '-' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $user->subunidade?->rotulo ?? '-' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <button wire:click="toggleActive({{ $user->id }})"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $user->active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $user->active ? 'Ativo' : 'Inativo' }}
                            </button>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                            <div class="inline-flex items-center justify-end gap-3">
                                <button type="button" wire:click="openEdit({{ $user->id }})" class="text-blue-600 hover:text-blue-800">
                                    Editar
                                </button>
                                <button
                                    type="button"
                                    wire:click="excluirUsuario({{ $user->id }})"
                                    wire:confirm="Excluir definitivamente o usuário {{ $user->name }}? Esta ação não pode ser desfeita."
                                    class="text-red-600 hover:text-red-800"
                                >
                                    Excluir
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">
                            Nenhum usuário cadastrado.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $users->links() }}
    </div>

    {{-- Modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="closeModal"></div>

                <div class="relative bg-white rounded-lg shadow-xl max-w-lg w-full p-6 z-10">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        {{ $editingUserId ? 'Editar Usuário' : 'Novo Usuário' }}
                    </h3>

                    <form wire:submit="save" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nome do Responsável</label>
                            <input wire:model="name" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                            @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Tipo de acesso</label>
                            <select wire:model.live="tipo" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                <option value="principal">Principal (login por e-mail)</option>
                                <option value="fundo">Fundo (login por usuário)</option>
                            </select>
                            @error('tipo') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            <p class="mt-1 text-xs text-gray-500">
                                {{ $tipo === 'fundo'
                                    ? 'Login por usuário e senha, restrito a um fundo da secretaria.'
                                    : 'Login por e-mail. Vê a LOA completa, preenche a sede e envia.' }}
                            </p>
                        </div>

                        @if ($tipo === 'fundo')
                            <div wire:key="campo-username-fundo">
                                <label class="block text-sm font-medium text-gray-700">Nome de usuário</label>
                                <input wire:key="input-username-fundo" wire:model="username" type="text" autocomplete="off" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                @error('username') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>
                            <div wire:key="campo-email-fundo">
                                <label class="block text-sm font-medium text-gray-700">E-mail (opcional)</label>
                                <input wire:key="input-email-fundo" wire:model="email" type="email" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                @error('email') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>
                        @else
                            <div wire:key="campo-email-principal">
                                <label class="block text-sm font-medium text-gray-700">E-mail</label>
                                <input wire:key="input-email-principal" wire:model="email" type="email" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                @error('email') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Telefone / Ramal</label>
                                <input wire:model="phone" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                @error('phone') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Nome do Secretário</label>
                                <input wire:model="nome_secretario" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                @error('nome_secretario') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Secretaria</label>
                            <select wire:model.live="unidade_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                <option value="">Selecione...</option>
                                @foreach ($unidades as $unidade)
                                    <option value="{{ $unidade->id }}">{{ $unidade->codigo }} - {{ $unidade->descricao }}</option>
                                @endforeach
                            </select>
                            @error('unidade_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        </div>

                        @if ($tipo === 'fundo')
                            <div wire:key="campo-fundo-select">
                                <label class="block text-sm font-medium text-gray-700">Fundo</label>
                                <select wire:key="input-subunidade-fundo" wire:model="subunidade_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                    <option value="">Selecione...</option>
                                    @foreach ($subunidadesFundo as $sub)
                                        <option value="{{ $sub->id }}">{{ $sub->rotulo }}</option>
                                    @endforeach
                                </select>
                                @error('subunidade_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                @if ($unidade_id && $subunidadesFundo->isEmpty())
                                    <p class="mt-1 text-xs text-amber-600">Esta secretaria não possui fundos cadastrados.</p>
                                @endif
                            </div>
                        @endif

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">
                                    Senha {{ $editingUserId ? '(deixe vazio para manter)' : '' }}
                                </label>
                                <input wire:model="password" type="password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                @error('password') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Confirmar Senha</label>
                                <input wire:model="password_confirmation" type="password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                            </div>
                        </div>

                        <div class="flex justify-end space-x-3 pt-4 border-t">
                            <button type="button" wire:click="closeModal"
                                class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 transition">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                                {{ $editingUserId ? 'Atualizar' : 'Criar Usuário' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
