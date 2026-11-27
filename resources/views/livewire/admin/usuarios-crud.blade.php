<div class="py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
        @if (session('exito'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('exito') }}</div>
        @endif

        @error('usuarios')
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
        @enderror

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Administrar usuarios</h1>
                <p class="mt-1 text-sm text-gray-500">Crea cuentas, actualiza sus datos y asigna permisos de administrador.</p>
            </div>
            <button wire:click="nuevo" type="button" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Nuevo usuario</button>
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-sm">
            <div class="border-b border-gray-100 p-4">
                <label for="buscar-usuarios" class="sr-only">Buscar usuarios</label>
                <input id="buscar-usuarios" wire:model.live.debounce.300ms="buscar" type="search" placeholder="Buscar por nombre o correo…" class="w-full max-w-md rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">Usuario</th>
                            <th scope="col" class="px-5 py-3">Rol</th>
                            <th scope="col" class="px-5 py-3">Creado</th>
                            <th scope="col" class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($usuarios as $usuario)
                            <tr wire:key="usuario-{{ $usuario->id }}" class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-gray-900">{{ $usuario->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $usuario->email }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($usuario->es_admin)
                                        <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">Administrador</span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">Usuario</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-gray-500">{{ $usuario->created_at?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-3">
                                        <button wire:click="editar({{ $usuario->id }})" type="button" class="font-medium text-blue-600 hover:text-blue-800">Editar</button>
                                        @if (auth()->id() !== $usuario->id)
                                            <button wire:click="eliminar({{ $usuario->id }})" wire:confirm="¿Eliminar este usuario? Esta acción no se puede deshacer." type="button" class="font-medium text-red-600 hover:text-red-800">Eliminar</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-gray-500">No hay usuarios que coincidan con la búsqueda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-100 p-4">{{ $usuarios->links() }}</div>
        </div>
    </div>

    @if ($mostrarFormulario)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/40 px-4 py-10" wire:keydown.escape="cancelar">
            <div class="mx-auto max-w-2xl rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">{{ $usuarioId ? 'Editar usuario' : 'Nuevo usuario' }}</h2>
                    <button wire:click="cancelar" type="button" aria-label="Cerrar" class="text-2xl text-gray-400">&times;</button>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="usuario-nombre" class="text-sm font-medium text-gray-700">Nombre</label>
                        <input id="usuario-nombre" wire:model="nombre" autocomplete="name" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                        @error('nombre')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="usuario-email" class="text-sm font-medium text-gray-700">Correo electrónico</label>
                        <input id="usuario-email" wire:model="email" type="email" autocomplete="email" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                        @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="usuario-password" class="text-sm font-medium text-gray-700">{{ $usuarioId ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</label>
                        <input id="usuario-password" wire:model="password" type="password" autocomplete="new-password" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                        @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="usuario-password-confirmation" class="text-sm font-medium text-gray-700">Confirmar contraseña</label>
                        <input id="usuario-password-confirmation" wire:model="passwordConfirmation" type="password" autocomplete="new-password" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                        @error('passwordConfirmation')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-gray-700 sm:col-span-2">
                        <input wire:model="esAdmin" type="checkbox" @disabled(auth()->id() === $usuarioId) class="rounded border-gray-300 text-blue-600">
                        Administrador
                    </label>
                    @error('esAdmin')<p class="text-xs text-red-600 sm:col-span-2">{{ $message }}</p>@enderror
                </div>

                <div class="mt-6 flex justify-end gap-3 border-t border-gray-100 pt-4">
                    <button wire:click="cancelar" type="button" class="rounded-lg px-4 py-2 text-sm text-gray-600">Cancelar</button>
                    <button wire:click="guardar" wire:loading.attr="disabled" type="button" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Guardar</button>
                </div>
            </div>
        </div>
    @endif
</div>
