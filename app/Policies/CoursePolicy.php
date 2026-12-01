<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    /** Un formateur ne gère que ses propres cours ; l'admin gère tout. */
    public function update(User $user, Course $course): bool
    {
        return $user->isAdmin() || $course->user_id === $user->id;
    }

    public function delete(User $user, Course $course): bool
    {
        return $this->update($user, $course);
    }

    /** Accès au contenu complet : inscrit, propriétaire ou admin. */
    public function learn(User $user, Course $course): bool
    {
        return $this->update($user, $course)
            || ($course->isPublished() && $user->isEnrolledIn($course));
    }
}
