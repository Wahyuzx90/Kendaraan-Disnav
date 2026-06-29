@if(session('ok'))
    <div class="flash">{{ session('ok') }}</div>
@endif
@if($errors->any())
    <div class="errors">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif
