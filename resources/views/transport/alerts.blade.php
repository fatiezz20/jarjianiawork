@if (session('success'))
    <p class="transport-message" role="status">{{ session('success') }}</p>
@endif

@if ($errors->any())
    <div class="transport-message transport-message-error" role="alert">
        <ul>
            @foreach (array_slice($errors->all(), 0, 12) as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
