<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnionCmsAndInviteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_union_lead_can_invite_member_without_default_password_and_accept_invite(): void
    {
        $lead = User::factory()->unionLead()->create();
        $reviewer = User::factory()->create(['role' => User::ROLE_UNION_REVIEWER]);

        // Reviewer cannot access team or CMS
        $this->actingAs($reviewer)->get(route('union.team.index'))->assertForbidden();
        $this->actingAs($reviewer)->get(route('union.cms.edit'))->assertForbidden();

        // Union Lead creates invite
        $response = $this->actingAs($lead)
            ->post(route('union.team.invite'), [
                'name' => 'Hanna Tesfaye',
                'email' => 'hanna.union@bit.edu.et',
                'role' => User::ROLE_UNION_REVIEWER,
                'title' => 'Dormitory Liaison',
            ]);

        $response->assertRedirect(route('union.team.index'));
        $inviteUrl = session('invite_link');
        $this->assertNotEmpty($inviteUrl);

        $invited = User::where('email', 'hanna.union@bit.edu.et')->firstOrFail();
        $this->assertNull($invited->password);
        $this->assertNull($invited->activated_at);

        // Invited user opens setup link as guest and sets strong password
        auth()->logout();
        $this->get($inviteUrl)->assertOk()->assertSeeText('Hanna Tesfaye');

        $this->post($inviteUrl, [
            'password' => 'BiTUnionStrong2026',
            'password_confirmation' => 'BiTUnionStrong2026',
        ])->assertRedirect(route('union.cases.index'));

        $this->assertAuthenticatedAs($invited);
        $this->assertNotNull($invited->fresh()->activated_at);
        $this->assertNull($invited->fresh()->invite_token_hash);
    }

    public function test_union_lead_can_customize_portal_cms_settings(): void
    {
        $lead = User::factory()->unionLead()->create();

        $this->actingAs($lead)->patch(route('union.cms.settings.update'), [
            '_cms_tab' => 'copy',
            'site_name' => 'BiT Voice Portal',
            'campus_name' => 'Bahir Dar Institute of Technology',
            'portal_subtitle' => 'Students’ Union Support Desk',
            'hero_badge' => 'Confidential · Fast · Human-Reviewed',
            'hero_title' => 'Speak up safely across BiT.',
            'hero_subtitle' => 'Updated custom hero subtitle from CMS.',
            'primary_cta_label' => 'Report a concern',
            'secondary_cta_label' => 'Track a report',
            'urgent_cta_label' => 'Get urgent help',
            'independent_cta_label' => 'Union complaint?',
            'independent_banner_title' => 'Independent BiT Oversight Path',
            'independent_banner_body' => 'Independent review channel.',
            'how_step_1_title' => 'Step One',
            'how_step_1_body' => 'Submit easily.',
            'how_step_2_title' => 'Step Two',
            'how_step_2_body' => 'Union reviews manually.',
            'how_step_3_title' => 'Step Three',
            'how_step_3_body' => 'Track privately.',
            'footer_note' => 'BiT Students’ Union 2026',
            'theme_preset' => 'tana_emerald',
            'primary_color' => '#064e3b',
            'accent_color' => '#10b981',
            'highlight_color' => '#f59e0b',
            'surface_mode' => 'light_glass',
            'glass_intensity' => 'bold',
            'motion_preset' => 'full',
            'enable_webgl_glass' => '1',
            'telegram_enabled' => '1',
        ])->assertRedirect(route('union.cms.edit').'#copy');

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Speak up safely across BiT.')
            ->assertSeeText('BiT Voice Portal');
    }

    public function test_cms_actions_return_to_their_section_and_render_malformed_form_values_safely(): void
    {
        $this->actingAs(User::factory()->unionLead()->create());
        $cmsUrl = route('union.cms.edit');

        $this->post(route('union.cms.contacts.store'), [
            'title' => 'Facilities desk',
            'office' => 'Facilities',
            'pathway_type' => 'urgent',
        ])->assertRedirect($cmsUrl.'#contacts');
        $this->post(route('union.cms.categories.store'), [
            'name' => 'Facilities question',
        ])->assertRedirect($cmsUrl.'#categories');

        $this->post(route('union.cms.contacts.store'), [
            'title' => ['invalid'],
            'office' => 'Facilities',
            'pathway_type' => 'urgent',
        ])->assertRedirect($cmsUrl.'#contacts')->assertSessionHasErrors('title');
        $this->get($cmsUrl)->assertOk()->assertSee('contact-new-title-error');
    }

    public function test_deactivating_a_pending_invite_keeps_it_from_being_redeemed(): void
    {
        $this->actingAs(User::factory()->unionLead()->create())->post(route('union.team.invite'), [
            'name' => 'Pending Reviewer',
            'email' => 'pending@bit.edu.et',
            'role' => User::ROLE_UNION_REVIEWER,
        ])->assertRedirect(route('union.team.index'));
        $inviteUrl = session('invite_link');
        $reviewer = User::where('email', 'pending@bit.edu.et')->firstOrFail();

        $this->from(route('union.team.index'))
            ->patch(route('union.team.toggle-active', $reviewer))
            ->assertRedirect(route('union.team.index'));
        auth()->logout();

        $this->get($inviteUrl)->assertNotFound();
        $this->post($inviteUrl, [
            'password' => 'BiTUnionStrong2026',
            'password_confirmation' => 'BiTUnionStrong2026',
        ])->assertNotFound();
        $this->assertGuest();
        $this->assertFalse($reviewer->fresh()->is_active);
        $this->assertNull($reviewer->fresh()->activated_at);
    }

    public function test_cli_bootstrap_command_creates_invited_account(): void
    {
        $this->artisan('union:create-account', [
            'email' => 'lead.cli@bit.edu.et',
            'name' => 'CLI Union Lead',
            '--role' => 'union_lead',
            '--invite' => true,
        ])->assertSuccessful();

        $user = User::where('email', 'lead.cli@bit.edu.et')->firstOrFail();
        $this->assertSame(User::ROLE_UNION_LEAD, $user->role);
        $this->assertNull($user->password);
        $this->assertNotNull($user->invite_token_hash);
    }

    public function test_env_bootstrap_command_idempotently_provisions_union_and_oversight(): void
    {
        config([
            'portal.bootstrap.union_email' => 'boot.lead@bit.edu.et',
            'portal.bootstrap.union_name' => 'Boot Union Lead',
            'portal.bootstrap.union_password' => 'BootLeadStrong2026',
            'portal.bootstrap.oversight_email' => 'boot.ombuds@bit.edu.et',
            'portal.bootstrap.oversight_name' => 'Boot Ombuds',
            'portal.bootstrap.oversight_password' => 'BootOmbudsStrong2026',
        ]);

        $this->artisan('union:bootstrap-env')->assertSuccessful();
        $this->artisan('union:bootstrap-env')->assertSuccessful();

        $this->assertSame(1, User::where('email', 'boot.lead@bit.edu.et')->where('role', User::ROLE_UNION_LEAD)->count());
        $this->assertSame(1, User::where('email', 'boot.ombuds@bit.edu.et')->where('role', User::ROLE_INDEPENDENT_OVERSIGHT)->count());
    }
}
