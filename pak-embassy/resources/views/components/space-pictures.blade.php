@props(['space'])
@php($pictures = $space->images)
@if($pictures->count() > 1)
<div id="spacePictures" class="carousel slide">
    <div class="carousel-inner">
        @foreach($pictures as $picture)
        <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
            <img src="{{ asset('storage/' . $picture->path) }}" class="card-img-top" alt="{{ $space->name }}, picture {{ $loop->iteration }}">
        </div>
        @endforeach
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#spacePictures" data-bs-slide="prev">
        <span class="carousel-control-prev-icon bg-dark rounded-circle p-3" aria-hidden="true"></span><span class="visually-hidden">Previous picture</span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#spacePictures" data-bs-slide="next">
        <span class="carousel-control-next-icon bg-dark rounded-circle p-3" aria-hidden="true"></span><span class="visually-hidden">Next picture</span>
    </button>
</div>
@else
<img src="{{ uploaded_image_url($pictures->first()?->path, 'user-dash-img/workSpace-two.png') }}" class="card-img-top" alt="{{ $space->name }}">
@endif
