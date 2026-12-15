<?php

namespace FredBradley\AssetBank\Data;

/**
 * An Asset Bank user, from GET /users/{id}, a user search or GET /authenticated-user.
 *
 * To change a user, PUT them back whole with your changes: $users->update($id, $user->with(['emailAddress' =>
 * '…'])). groupIds sets the groups they are in.
 */
readonly class User extends Data
{
    /**
     * @param  string|null  $url  The user's resource URL.
     * @param  string|null  $lightboxUrl  Where the user's lightboxes are.
     * @param  int|null  $id  The user's id (the cloud; read it from the URL for the legacy API).
     * @param  string|null  $username  The user's username.
     * @param  string|null  $forename  Their forename.
     * @param  string|null  $surname  Their surname.
     * @param  string|null  $emailAddress  Their email address.
     * @param  array<mixed>|null  $groupIds  The ids of the groups they are in.
     * @param  bool|null  $isAdmin  Whether they are an administrator (the cloud).
     * @param  bool|null  $isOrgUnitAdmin  Whether they administer an organisational unit (the cloud).
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $url = null,
        public ?string $lightboxUrl = null,
        public ?int $id = null,
        public ?string $username = null,
        public ?string $forename = null,
        public ?string $surname = null,
        public ?string $emailAddress = null,
        public ?array $groupIds = null,
        public ?bool $isAdmin = null,
        public ?bool $isOrgUnitAdmin = null,
        public array $extra = [],
    ) {}

    /**
     * The user's id: as sent, or from their URL.
     */
    public function userId(): ?int
    {
        return $this->id ?? $this->urlId();
    }

    /**
     * Forename and surname, as one.
     */
    public function fullName(): string
    {
        return trim(($this->forename ?? '').' '.($this->surname ?? ''));
    }
}
