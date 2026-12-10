<x-union-layout title="Team & Invites">
    <header>
        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Team &amp; invites</h1>
        <p class="mt-2 max-w-2xl text-sm text-muted">Manage reviewer access and invite Students’ Union or Independent Oversight members with one-time setup links.</p>
    </header>

    @if(session('invite_link'))
        <section class="panel border-emerald-300 p-4 sm:p-5" aria-labelledby="invite-link-heading" x-data="{
            copied: false,
            async copyLink() {
                try {
                    await navigator.clipboard.writeText(this.$refs.link.value)
                    this.copied = true
                } catch {
                    this.$refs.link.focus()
                    this.$refs.link.select()
                }
            }
        }">
            <label id="invite-link-heading" for="new-invite-link" class="text-base font-bold">One-time setup link</label>
            <p class="mt-1 text-sm text-muted">Share this link privately. It expires in 48 hours.</p>
            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                <input id="new-invite-link" x-ref="link" type="url" value="{{ session('invite_link') }}" readonly class="field-control min-w-0 flex-1 font-mono" @focus="$el.select()">
                <button type="button" class="button-secondary" @click="copyLink()">
                    <span x-text="copied ? 'Copied' : 'Copy link'" aria-live="polite">Copy link</span>
                </button>
            </div>
        </section>
    @endif

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,0.85fr)_minmax(0,1.35fr)]">
        <section class="panel min-w-0 p-4 sm:p-6" aria-labelledby="invite-heading">
            <h2 id="invite-heading" class="text-lg font-bold tracking-tight">Invite a member</h2>
            <p class="mt-1 text-sm text-muted">The recipient sets their password using the invite link.</p>
            <form action="{{ route('union.team.invite') }}" method="POST" class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-1">
                @csrf
                <div class="min-w-0">
                    <label for="invite-name" class="field-label mb-1.5">Full name</label>
                    <input id="invite-name" type="text" name="name" value="{{ is_string(old('name')) ? old('name') : '' }}" required maxlength="120" autocomplete="name" class="field-control" @error('name') aria-invalid="true" aria-describedby="invite-name-error" @enderror>
                    <x-input-error id="invite-name-error" class="mt-1.5" :messages="$errors->get('name')" />
                </div>
                <div class="min-w-0">
                    <label for="invite-email" class="field-label mb-1.5">Institutional email</label>
                    <input id="invite-email" type="email" name="email" value="{{ is_string(old('email')) ? old('email') : '' }}" required maxlength="160" autocomplete="email" class="field-control" @error('email') aria-invalid="true" aria-describedby="invite-email-error" @enderror>
                    <x-input-error id="invite-email-error" class="mt-1.5" :messages="$errors->get('email')" />
                </div>
                <div class="min-w-0">
                    <label for="invite-role" class="field-label mb-1.5">Role</label>
                    <select id="invite-role" name="role" required class="field-control" @error('role') aria-invalid="true" aria-describedby="invite-role-error" @enderror>
                        <option value="union_reviewer" @selected(old('role', 'union_reviewer') === 'union_reviewer')>Union Reviewer</option>
                        <option value="union_lead" @selected(old('role') === 'union_lead')>Union Lead (Full Access + CMS)</option>
                        <option value="independent_oversight" @selected(old('role') === 'independent_oversight')>Independent BiT Oversight</option>
                    </select>
                    <x-input-error id="invite-role-error" class="mt-1.5" :messages="$errors->get('role')" />
                </div>
                <div class="min-w-0">
                    <label for="invite-title" class="field-label mb-1.5">Title <span class="font-normal text-muted">(optional)</span></label>
                    <input id="invite-title" type="text" name="title" value="{{ is_string(old('title')) ? old('title') : '' }}" maxlength="100" placeholder="e.g. Academic Affairs Representative" class="field-control" @error('title') aria-invalid="true" aria-describedby="invite-title-error" @enderror>
                    <x-input-error id="invite-title-error" class="mt-1.5" :messages="$errors->get('title')" />
                </div>
                <label class="flex min-h-11 cursor-pointer items-start gap-2.5 rounded-lg border border-[var(--line)] bg-[var(--surface-subtle)] p-3 text-sm font-medium transition-colors hover:border-[var(--accent)] sm:col-span-2 xl:col-span-1">
                    <input type="checkbox" name="can_view_sensitive" value="1" @checked(old('can_view_sensitive')) class="mt-0.5 shrink-0">
                    Allow access to sensitive Union cases
                </label>
                <x-input-error class="sm:col-span-2 xl:col-span-1" :messages="$errors->get('can_view_sensitive')" />
                <button type="submit" class="button-primary w-full sm:col-span-2 xl:col-span-1">
                    <x-icon name="plus" class="h-4 w-4" />
                    Generate invite link
                </button>
            </form>
        </section>

        <section class="panel min-w-0" aria-labelledby="members-heading">
            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-4 sm:px-6">
                <h2 id="members-heading" class="text-lg font-bold tracking-tight">Team members</h2>
                <p class="text-xs font-semibold text-muted">{{ $members->count() }} {{ Str::plural('member', $members->count()) }}</p>
            </div>
            <ul>
                @foreach ($members as $member)
                    <li class="flex flex-wrap items-start justify-between gap-3 border-t border-[var(--line)] px-4 py-4 sm:px-6">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[var(--accent-soft)] text-sm font-bold text-[var(--accent-ink)]" aria-hidden="true">{{ Str::upper(Str::substr($member->name, 0, 1)) }}</span>
                            <div class="min-w-0">
                                <h3 class="break-words text-sm font-bold">
                                    {{ $member->name }}
                                    @if($member->id === auth()->id()) <span class="font-medium text-muted">(you)</span> @endif
                                </h3>
                                <p class="mt-0.5 break-all text-xs text-muted">{{ $member->email }}</p>
                                <div class="mt-2 flex flex-wrap gap-x-2 gap-y-1 text-xs">
                                    <span class="rounded-full bg-[var(--surface-subtle)] px-2 py-0.5 font-semibold">{{ $member->roleLabel() }}</span>
                                    @if(!$member->activated_at)
                                        <span class="rounded-full bg-amber-50 px-2 py-0.5 font-semibold text-amber-900">Pending invite</span>
                                    @endif
                                    @if(!$member->is_active)
                                        <span class="rounded-full bg-rose-50 px-2 py-0.5 font-semibold text-rose-800">Inactive</span>
                                    @endif
                                    @if($member->title && $member->title !== $member->roleLabel())
                                        <span class="break-words py-0.5 text-muted">{{ $member->title }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if(!$member->isUnionLead() && $member->isUnionStaff())
                                <form action="{{ route('union.team.toggle-sensitive', $member) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="button-secondary !px-3 !text-xs" aria-label="{{ $member->can_view_sensitive ? 'Restrict' : 'Allow' }} sensitive case access for {{ $member->name }}">
                                        {{ $member->can_view_sensitive ? 'Sensitive: allowed' : 'Sensitive: restricted' }}
                                    </button>
                                </form>
                            @endif
                            @if(!$member->activated_at && $member->is_active)
                                <form action="{{ route('union.team.regenerate-invite', $member) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="button-secondary !px-3 !text-xs" aria-label="Reissue invite for {{ $member->name }}">Reissue invite</button>
                                </form>
                            @endif
                            @if($member->id !== auth()->id())
                                <form action="{{ route('union.team.toggle-active', $member) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="button-secondary !px-3 !text-xs" aria-label="{{ $member->is_active ? 'Deactivate' : 'Activate' }} {{ $member->name }}">
                                        {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-union-layout>
