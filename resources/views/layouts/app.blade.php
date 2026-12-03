<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="A private, browser-resident yearly planning workspace.">
    <meta name="author" content="Yan Naing Myint">
    <link rel="author" href="https://www.facebook.com/yannaingcw">
    <meta name="repository" content="https://github.com/orcakrilozona-cv/yearlyplanner">
    <title>@yield('title', 'Yearly Planner')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @yield('content')
    <footer class="site-footer">
        <span>Yearly Planner by Yan Naing Myint</span>
        <a href="https://github.com/orcakrilozona-cv/yearlyplanner" rel="noopener noreferrer">Repository</a>
        <a href="https://www.facebook.com/yannaingcw" rel="noopener noreferrer">Author</a>
    </footer>
</body>
</html>
