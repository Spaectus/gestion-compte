<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Beneficiary;
use App\Entity\Formation;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

/**
 * A formation carries roles: whoever followed it holds them, as much as the
 * roles set on their account.
 *
 * @internal
 */
class UserTest extends TestCase
{
    public function testAnAccountHoldsTheRolesOfTheFormationsOfItsBeneficiary(): void
    {
        $user = $this->aUserWithFormations($this->aFormation('ROLE_SHIFT_MANAGER'), $this->aFormation('ROLE_USER_VIEWER', 'ROLE_FINANCE_MANAGER'));
        $user->addRole('ROLE_ADMIN');

        $roles = $user->getRoles();

        sort($roles);
        $this->assertSame(['ROLE_ADMIN', 'ROLE_FINANCE_MANAGER', 'ROLE_SHIFT_MANAGER', 'ROLE_USER', 'ROLE_USER_VIEWER'], $roles);
        $this->assertTrue($user->hasRole('ROLE_SHIFT_MANAGER'));
    }

    public function testAnAccountWithoutFormationOnlyHoldsItsOwnRoles(): void
    {
        $user = $this->aUserWithFormations();
        $user->addRole('ROLE_USER_MANAGER');

        $roles = $user->getRoles();

        sort($roles);
        $this->assertSame(['ROLE_USER', 'ROLE_USER_MANAGER'], $roles);
        $this->assertFalse($user->hasRole('ROLE_SHIFT_MANAGER'));
    }

    public function testAnAccountWithoutBeneficiaryOnlyHoldsItsOwnRoles(): void
    {
        $user = new User();
        $user->addRole('ROLE_ADMIN');

        $roles = $user->getRoles();

        sort($roles);
        $this->assertSame(['ROLE_ADMIN', 'ROLE_USER'], $roles);
    }

    /**
     * The same role on the account, on a formation and on another one is held once,
     * and the list has no gap in its keys.
     */
    public function testARoleHeldSeveralTimesIsListedOnce(): void
    {
        $user = $this->aUserWithFormations($this->aFormation('ROLE_ADMIN', 'ROLE_USER'), $this->aFormation('ROLE_ADMIN'));
        $user->addRole('ROLE_ADMIN');

        $roles = $user->getRoles();

        $this->assertSame(array_keys($roles), range(0, count($roles) - 1));
        sort($roles);
        $this->assertSame(['ROLE_ADMIN', 'ROLE_USER'], $roles);
    }

    /**
     * The roles of a formation are not copied on the account: they leave with it.
     */
    public function testTheRolesOfAFormationLeaveWithIt(): void
    {
        $formation = $this->aFormation('ROLE_SHIFT_MANAGER');
        $user = $this->aUserWithFormations($formation);
        $this->assertTrue($user->hasRole('ROLE_SHIFT_MANAGER'), 'Precondition: the formation gives the role.');

        $user->getBeneficiary()->removeFormation($formation);

        $this->assertFalse($user->hasRole('ROLE_SHIFT_MANAGER'));
    }

    private function aUserWithFormations(Formation ...$formations): User
    {
        $beneficiary = new Beneficiary();
        foreach ($formations as $formation) {
            $beneficiary->addFormation($formation);
        }
        $user = new User();
        $user->setBeneficiary($beneficiary);

        return $user;
    }

    private function aFormation(string ...$roles): Formation
    {
        $formation = new Formation();
        // no setter: the roles of a formation are only written in the database
        $property = new \ReflectionProperty(Formation::class, 'roles');
        $property->setValue($formation, $roles);

        return $formation;
    }
}
