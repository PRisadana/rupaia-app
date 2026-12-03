<div class="container my-4">
    <div class="p-5 text-center bg-body-tertiary rounded-3">
        <img src="{{ $user->profile_photo_path ? asset('storage/' . $user->profile_photo_path) : asset('aset/rupaia_logo.png') }}"
            alt="Profile" class="rounded-circle shadow-sm" width="100" height="100" style="object-fit: cover;">
        <h1 class="text-body-emphasis my-3">{{ $user->name }}</h1>
        <p class="col-lg-8 mx-auto my-3 fs-5 text-muted">{{ $user->bio ?? 'This user has not set a bio yet.' }}</p>
    </div>
</div>

<ul class="nav nav-underline justify-content-center">
    <li class="nav-item text-decoration-none ">
        <a class="nav-link {{ $active === 'portfolio' ? 'active' : '' }} text-black"
            href="{{ route('authors.show', $user->id) }}">{{ $user->name }}'s Portfolio</a>
    </li>
    <li class="nav-item text-decoration-none ">
        <a class="nav-link {{ $active === 'content' ? 'active' : '' }} text-black"
            href="{{ route('authors.show.published', $user->id) }}">Published Content</a>
    </li>
    <li class="nav-item text-decoration-none ">
        <a class="nav-link {{ $active === 'folders' ? 'active' : '' }} text-black"
            href="{{ route('authors.show.folders', $user->id) }}">Published Folders</a>
    </li>
</ul>
