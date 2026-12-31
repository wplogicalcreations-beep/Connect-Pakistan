<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Disclaimer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous" rel="stylesheet">
    <link href="{{ asset('css/styles.css') }}" rel="stylesheet">
    <link rel="icon" href="{{ asset('img/embassy-logo.svg') }}" type="image/x-icon">
</head>

<body>
<div class="diaspora">
    <div class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
        <div class="bg-white rounded shadow-sm p-4 p-md-5" style="max-width: 640px;">
            <div class="text-center">
                <img src="{{ asset('img/embassy-logo.svg') }}" alt="Embassy of Pakistan" class="mb-4">
                <h4>One last step</h4>
                <p class="text-muted">
                    {{ $isCompany ? "Your company's account" : 'Your account' }} ({{ auth()->user()->email }}) was created by the Embassy.
                    Please read and accept the disclaimer to continue. You can check and update your details in your profile afterwards.
                </p>
            </div>

            <form method="POST" action="{{ route('disclaimer.accept') }}">
                @csrf
                <div class="form-check mt-4">
                    <input class="form-check-input" type="checkbox" id="disclaimer" name="disclaimer" value="1" required aria-describedby="disclaimer_error">
                    <label class="form-check-label" for="disclaimer">
                        {{ config($isCompany ? 'disclaimers.company' : 'disclaimers.individual') }} <span class="text-danger">*</span>
                    </label>
                </div>
                <div id="disclaimer_error" class="text-danger small mt-1">{{ $errors->first('disclaimer') }}</div>
                <button type="submit" class="btn btn-primary w-100 mt-4">Continue</button>
            </form>

            <form method="POST" action="{{ url($isCompany ? 'company/logout' : 'user/logout') }}" class="text-center mt-3">
                @csrf
                <button type="submit" class="btn btn-link text-muted">Log out</button>
            </form>
        </div>
    </div>
</div>
</body>

</html>
