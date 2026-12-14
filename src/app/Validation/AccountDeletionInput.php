<?php

declare(strict_types=1);

namespace Armasquads\Validation;

use Armasquads\Model\User;
use Armasquads\Service\Passwords;

/**
 * Checks the confirmation a user has to give before the account is deleted: the current password.
 */
final class AccountDeletionInput
{
    public static function validate(User $user, string $password): Validator
    {
        $validator = new Validator();

        if (Validator::isBlank($password)) {
            $validator->add('password', Validator::IS_EMPTY, 'ERROR_CHANGE_PASSWORD_ENTER_CURRENT');
        } elseif (!Passwords::verify($password, $user->passwordHash)) {
            $validator->add('password', Validator::INVALID_VALUE, 'ERROR_CHANGE_PASSWORD_WRONG');
        }

        return $validator;
    }
}
