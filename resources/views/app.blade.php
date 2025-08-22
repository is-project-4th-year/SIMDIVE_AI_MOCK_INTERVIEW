<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>SimDive</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>
    <div id="root">
        <!-- React app will mount here -->
        <div style="display: flex; justify-content: center; align-items: center; height: 100vh;">
            <p>Loading SimDive...</p>
        </div>
    </div>
    
    <!-- In production, you'd build and serve React assets here -->
    <!-- For development, React runs on port 3000 -->
</body>
</html>