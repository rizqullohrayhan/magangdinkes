<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\ChangeProfilePasswordRequest;
use App\Http\Requests\Profile\DeleteProfilePhotoRequest;
use App\Http\Requests\Profile\DownloadProfilePhotoRequest;
use App\Http\Requests\Profile\ShowProfileRequest;
use App\Http\Requests\Profile\UpdateProfileContactRequest;
use App\Http\Requests\Profile\UploadProfilePhotoRequest;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Renders and changes the authenticated account through the shared role routes. */
class ProfileController extends Controller
{
    /**
     * Inject the profile workflow.
     *
     * @param ProfileService $profiles
     */
    public function __construct(private ProfileService $profiles) {}

    /**
     * Render the owner's identity, organizational assignment and editable fields.
     *
     * @param ShowProfileRequest $request
     * @return View
     */
    public function show(ShowProfileRequest $request): View
    {
        $user = $request->user();
        $user->loadMissing(['intern.institution', 'supervisor']);

        return view('profile.show', [
            'user' => $user,
            'pendingEmail' => \App\Models\EmailChangeRequest::pending()->where('user_id', $user->id)->first(),
            'contact' => $this->profiles->contact($user),
            'subdivision' => $this->profiles->subdivision($user),
            'profileRoute' => str_replace('.show', '', $request->route()->getName()),
        ]);
    }

    /**
     * Save the validated contact fields.
     *
     * @param UpdateProfileContactRequest $request
     * @return RedirectResponse
     */
    public function updateContact(UpdateProfileContactRequest $request): RedirectResponse
    {
        $this->profiles->updateContact($request->user(), $request->validated());

        return back()->with('status', __('profile.contact_saved'));
    }

    /**
     * Replace the owner's private photo.
     *
     * @param UploadProfilePhotoRequest $request
     * @return RedirectResponse
     */
    public function uploadPhoto(UploadProfilePhotoRequest $request): RedirectResponse
    {
        $this->profiles->uploadPhoto($request->user(), $request->validated('photo'));

        return back()->with('status', __('profile.photo_saved'));
    }

    /**
     * Delete the owner's photo.
     *
     * @param DeleteProfilePhotoRequest $request
     * @return RedirectResponse
     */
    public function deletePhoto(DeleteProfilePhotoRequest $request): RedirectResponse
    {
        $this->profiles->deletePhoto($request->user());

        return back()->with('status', __('profile.photo_removed'));
    }

    /**
     * Stream the owner's photo as an attachment without client caching.
     *
     * @param DownloadProfilePhotoRequest $request
     * @return StreamedResponse
     */
    public function downloadPhoto(DownloadProfilePhotoRequest $request): StreamedResponse
    {
        $path = $request->user()->profile_photo_path;
        $disk = Storage::disk('local');
        abort_unless($path !== null && $disk->exists($path), 404);

        return $disk->download($path, 'foto-profil.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Change the password and rotate the current session ID.
     *
     * @param ChangeProfilePasswordRequest $request
     * @return RedirectResponse
     */
    public function changePassword(ChangeProfilePasswordRequest $request): RedirectResponse
    {
        $values = $request->validated();
        $session = $request->session();
        $this->profiles->changePassword($request->user(), $values['current_password'], $values['password'], $session->getId());
        $session->regenerate(true);

        return back()->with('status', __('profile.password_saved'));
    }
}
