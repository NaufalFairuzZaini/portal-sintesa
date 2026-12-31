<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; }
        .page { margin-bottom: 20px; page-break-after: always; }
        img { width: 100%; height: auto; }
    </style>
</head>
<body>
    @foreach($images as $img)
        <div class="page">
            <img src="{{ $img }}">
        </div>
    @endforeach
</body>
</html>