<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/../site-content.php'; ?>
    <title><?= e(site('meta.title')) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="<?php echo (isset($scriptName) && $scriptName == 'admin.php')
        ? '../assets/style.css'
        : './assets/style.css'; ?>">

    <link rel="icon" href="<?= site_v(site('couple.logo')) ?>">
        
    <link href="https://cdn.boxicons.com/3.0.8/fonts/basic/boxicons.min.css" rel="stylesheet">
    <link href="https://cdn.boxicons.com/3.0.8/fonts/filled/boxicons-filled.min.css" rel="stylesheet">
    <link href="https://cdn.boxicons.com/3.0.8/fonts/brands/boxicons-brands.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin> -->

    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <link
        href="https://fonts.googleapis.com/css2?family=Allura&family=Great+Vibes&family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Montserrat:wght@200;300;400;500&display=swap"
        rel="stylesheet">
    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <!-- Blush & Ink theme (shared nav, loader, music, footer + uploader restyle) -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Great+Vibes&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo (isset($scriptName) && $scriptName == 'admin.php') ? '../assets/site.css?v=16' : './assets/site.css?v=16'; ?>">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        // Dusty blue — softer, classic wedding tone
                        ocean: {
                            50: '#f4f7fa',
                            100: '#e6edf3',
                            200: '#cbd8e4',
                            300: '#a9bfd3',
                            400: '#86a3bd',
                            500: '#6886a3',
                            600: '#556f8a',
                            700: '#465b72',
                            800: '#3b4b5e',
                            900: '#2f3b4a',
                            950: '#1f2833',
                        },
                        gold: {
                            200: '#efe3c8',
                            300: '#e3cfa4',
                            400: '#cfb47e',
                            500: '#b8975a',
                            600: '#9a7a42',
                        },
                        pearl: '#faf7f2',
                    },
                    fontFamily: {
                        serif: ['"Cormorant Garamond"', 'serif'],
                        sans: ['"Montserrat"', 'sans-serif'],
                    },
                    animation: {
                        'float': 'float 6s ease-in-out infinite',
                        'fade-in-up': 'fadeInUp 1s ease-out forwards',
                        'spin-slow': 'spin 12s linear infinite',
                    },
                    keyframes: {
                        float: {
                            '0%, 100%': { transform: 'translateY(0)' },
                            '50%': { transform: 'translateY(-20px)' },
                        },
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(40px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        }
                    }
                }
            }
        }
    </script>
    <style>
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #faf7f2;
        }

        ::-webkit-scrollbar-thumb {
            background: #cfb47e;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #b8975a;
        }

        .glass {
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .glass-dark {
            background: rgba(12, 74, 110, 0.6);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .text-stroke {
            -webkit-text-stroke: 1px rgba(255, 255, 255, 0.3);
            color: transparent;
        }

        #loader {
            position: fixed;
            inset: 0;
            background: #faf7f2;
            z-index: 9999;
            display: flex;
            justify-content: center;
            align-items: center;
            transition: opacity 0.8s ease-out;
        }

        .reveal {
            opacity: 0;
            transform: translateY(30px);
            transition: all 1s cubic-bezier(0.5, 0, 0, 1);
        }

        .reveal.active {
            opacity: 1;
            transform: translateY(0);
            margin-top: 10px;
        }
    </style>
</head>