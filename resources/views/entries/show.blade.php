@extends('components.layouts.layout')

@section("content")
<div class="max-w-3/4 mx-auto">
    @include('partials.entries.single_entry', ['entry' => $entry, 'is_embed' => $is_embed, 'is_show' => true])
</div>
@endsection