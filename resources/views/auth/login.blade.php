@extends('layouts.app_org')

@section('content')
    <div class="container">
        <div class="row">
            <div class="col-lg-offset-3 col-lg-6 col-md-offset-2 col-md-8">
                <div class="form-container">
                    <div class="form-icon">
                        <a href="{{ url('/') }}" style="margin-bottom:20px">
                            <!--  {{ config('app.name', 'Laravel') }} -->
                            <img src="{{ URL::asset('/image/logo.png') }}"
                                style="border-radius: 50%; overflow: hidden; display:inline-block; vertical-align:middle; width: 250px; height: 160px;" />
                        </a>
                    </div>
                    <form class="form-horizontal" role="form" method="POST" action="{{ route('login') }}">
                        {{ csrf_field() }}
                        <h3 class="title">App Login</h3>
                        <div class="form-group">
                            <span class="input-icon"><i class="fa fa-envelope"></i></span>
                            <input id="username" type="username" class="form-control" name="username"
                                value="{{ old('username') }}" placeholder="Username" required autofocus>
                            @if ($errors->has('username'))
                                <span class="help-block">
                                    <strong>{{ $errors->first('username') }}</strong>
                                </span>
                            @endif
                        </div>
                        <div class="form-group">
                            <span class="input-icon"><i class="fa fa-lock"></i></span>
                            <input id="password" type="password" class="form-control" name="password"
                                placeholder="Password" required>
                            @if ($errors->has('password'))
                                <span class="help-block">
                                    <strong>{{ $errors->first('password') }}</strong>
                                </span>
                            @endif
                        </div>
                        <button class="btn signin">Login</button>
                        <span class="forgot-pass"><a href="{{ route('password.request') }}">Forgot Your Password?</a></span>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
