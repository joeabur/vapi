<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Payslip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Assumptions (adapted from vAPI's user-level model to a multi-tenant payroll model):
 * - Users and Payslips both have a `company_id` foreign key.
 * - Authenticated requests resolve the caller's tenant from `auth()->user()->company_id`,
 *   never from request parameters.
 * - Cross-tenant reads return 404 Not Found (or 403 Forbidden) to prevent ID enumeration.
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_from_company_a_cannot_read_company_b_payslip(): void
    {
        // Arrange: Create two separate tenants (Company A and Company B)
        $companyA = Company::factory()->create(['name' => 'Company A Ltd']);
        $companyB = Company::factory()->create(['name' => 'Company B Ltd']);

        $userA = User::factory()->create(['company_id' => $companyA->id]);
        $userB = User::factory()->create(['company_id' => $companyB->id]);

        $payslipB = Payslip::factory()->create([
            'company_id' => $companyB->id,
            'user_id' => $userB->id,
            'net_salary' => 150000,
        ]);

        // Act: Authenticate as Company A's user and attempt to fetch Company B's payslip
        $response = $this->actingAs($userA)
            ->getJson("/api/v1/payslips/{$payslipB->id}");

        // Assert: Access is denied and no payslip data is leaked
        $this->assertTrue(
            in_array($response->status(), [403, 404], true),
            "Expected 403 or 404, got {$response->status()}"
        );
        $response->assertDontSee('150000');
    }
}
