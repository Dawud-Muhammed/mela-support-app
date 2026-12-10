<x-union-layout title="My Profile" subtitle="Reviewer account and password settings">
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="glass-card rounded-[2rem] p-6 sm:p-8">
            <a href="{{ route('union.cases.index') }}" class="text-xs font-bold uppercase tracking-wider text-sky-700 hover:underline">← Back to Inbox</a>
            <h1 class="mt-2 text-2xl font-extrabold">Reviewer Profile</h1>
            <p class="mt-1 text-sm text-adaptive-muted">{{ $user->roleLabel() }} @if($user->title) · {{ $user->title }} @endif</p>
        </div>

        <div class="glass-card rounded-[2rem] p-6 sm:p-8">
            <div class="surface-readable rounded-2xl p-6 text-slate-900">
                <h2 class="text-lg font-bold">Account Information</h2>
                <form action="{{ route('profile.update') }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name" class="block text-xs font-bold text-slate-600">Full Name</label>
                            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                            @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email" class="block text-xs font-bold text-slate-600">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                            @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="phone" class="block text-xs font-bold text-slate-600">Phone (Optional)</label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                    </div>

                    <button type="submit" data-glass-lens class="glass-btn glass-btn-primary px-5 py-2.5 text-sm">Save Profile</button>
                </form>
            </div>
        </div>

        <div class="glass-card rounded-[2rem] p-6 sm:p-8">
            <div class="surface-readable rounded-2xl p-6 text-slate-900">
                <h2 class="text-lg font-bold">Update Password</h2>
                <form action="{{ route('profile.password') }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="current_password" class="block text-xs font-bold text-slate-600">Current Password</label>
                        <input id="current_password" type="password" name="current_password" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                        @error('current_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="block text-xs font-bold text-slate-600">New Password</label>
                            <input id="password" type="password" name="password" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                            @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold text-slate-600">Confirm New Password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                        </div>
                    </div>

                    <button type="submit" data-glass-lens class="glass-btn glass-btn-primary px-5 py-2.5 text-sm">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</x-union-layout>
