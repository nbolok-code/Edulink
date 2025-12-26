<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edulink - ClassConnect</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        /* Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        html {
            scroll-behavior: smooth;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            color: #000;
            line-height: 1.3;
            background-color: #fff;
            overflow-x: hidden;
        }

        /* Header - Modern with Improved Active Nav */
        .header-container {
            background: #fff;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            transition: all 0.4s ease;
            
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Logo */
        .logo {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: #000;
            letter-spacing: -0.5px;
            position: relative;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .logo span {
            color: orange;
        }

        /* Navigation with Improved Active State */
        .nav {
            display: flex;
            gap: 0.5rem;
            position: relative;
        }

        .nav-item {
            position: relative;
        }

        .nav-item a {
            color: #000;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
            padding: 0.6rem 1.2rem;
            border-radius: 50px;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-item a::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: black;
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }

        .nav-item.active a {
            color: orange;
            font-weight: 600;
        }

        .nav-item.active a::before {
            transform: scaleX(1);
        }

        .nav-item.login a {
            background: black;
            color: white;
            font-weight: 600;
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            transition: all 0.3s ease;
        }

        .nav-item.login a:hover {
            background: black;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(255,165,0,0.2);
        }

        .nav-indicator {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 2px;
            background: orange;
            transition: all 0.3s ease;
            z-index: 1;
            border-radius: 2px;
        }

        /* Hero Section with Education Illustration */
        .hero {
            padding: 10rem 2rem 5rem;
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            gap: 4rem;
            min-height: 100vh;
            position: relative;
        }

        .hero-content {
            flex: 1;
            min-width: 300px;
            position: relative;
            z-index: 2;
        }

        .main-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            line-height: 1.1;
            color: #000;
            transform: translateX(-50px);
            opacity: 0;
            animation: slideInLeft 1s ease-out forwards;
        }

        .hero-text {
            font-size: 1.2rem;
            margin-bottom: 2.5rem;
            color: black;
            transform: translateX(-50px);
            opacity: 0;
            animation: slideInLeft 1s ease-out 0.2s forwards;
        }

        .hero-illustration {
            flex: 1;
            min-width: 300px;
            height: 400px;
            position: relative;
            opacity: 0;
            transform: translateX(50px);
            animation: slideInRight 1s ease-out 0.3s forwards;
        }
        .hero-illustration {
    position: relative;
    overflow: hidden;
    border-radius: 16px;
}

.hero-illustration::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: url('https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80') center/cover no-repeat;
    border-radius: 16px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
}

.hero-illustration::after {
    content: '';
    position: absolute;
    top: -10px; /* Adjust position to make the wave fit */
    left: 0;
    width: 100%;
    height: 100px; /* Adjust height */
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="1" d="M0,64C40,80,80,128,120,144C160,160,200,128,240,112C280,96,320,128,360,133.3C400,139,440,117,480,106.7C520,96,560,96,600,101.3C640,107,680,117,720,122.7C760,128,800,128,840,133.3C880,139,920,149,960,165.3C1000,181,1040,203,1080,208C1120,213,1160,203,1200,192C1240,181,1280,171,1320,165.3C1360,160,1400,160,1440,165.3L1440,320L0,320Z"></path></svg>');
    background-size: cover;
}



        .section-divider {
            position: absolute;
            bottom: -50px;
            left: 0;
            width: 100%;
            height: 100px;
            background: #fff;
            clip-path: polygon(0 0, 100% 50%, 100% 100%, 0% 100%);
            z-index: 1;
        }

        /* Cards Section with Professional Animations */
        .cards-section {
            max-width: 1200px;
            margin: 0 auto;
            padding: 5rem 2rem;
            position: relative;
        }

        .section-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            text-align: center;
            position: relative;
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.8s ease;
        }

        .section-title.animate {
            opacity: 1;
            transform: translateY(0);
        }

        .section-title::after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background: orange;
            margin: 1rem auto 0;
            transform: scaleX(0);
            transform-origin: center;
            transition: transform 0.8s ease 0.3s;
        }

        .section-title.animate::after {
            transform: scaleX(1);
        }

        .cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2.5rem;
        }

        /* Professional Card Animations */
        .card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 
        0 1px 1px rgba(0, 0, 0, 0.08),
        0 2px 2px rgba(0, 0, 0, 0.08),
        0 4px 4px rgba(0, 0, 0, 0.08),
        0 8px 8px rgba(0, 0, 0, 0.08),
        0 16px 16px rgba(0, 0, 0, 0.08),
        0 32px 32px rgba(0, 0, 0, 0.08);
    transition: all 0.6s cubic-bezier(0.165, 0.84, 0.44, 1);
    transform: translateY(50px) scale(0.95);
    opacity: 0;
    position: relative;
    z-index: 2;
    border: 1px solid rgba(0, 0, 0, 0.04); /* subtle border for depth */
}

/* Optional: Animation to reveal the card */
.card.animate-in {
    transform: translateY(0) scale(1);
    opacity: 1;
}

        .card.animate {
            opacity: 1;
            transform: translateY(0) scale(1);
        }

        .card:hover {
            transform: translateY(-10px) scale(1.03);
            box-shadow: 0 25px 50px rgba(0,0,0,0.1);
        }

        .card-image {
            height: 200px;
            background: #f5f7fa;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: orange;
            position: relative;
            overflow: hidden;
        }

        .card-content {
            padding: 2rem;
        }

        .card-title {
            font-family: 'Space Grotesk', sans-serif;
            color: #000;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .card-text {
            color: black;
            margin-bottom: 1.5rem;
        }

        /* Zoom Effect Sections */
        .zoom-section {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 5rem 2rem;
            opacity: 0;
            transform: scale(0.9);
            transition: all 0.8s cubic-bezier(0.165, 0.84, 0.44, 1);
            position: relative;
        }

        .zoom-section.animate {
            opacity: 1;
            transform: scale(1);
        }

        /* Footer */
        .footer {
            background: #000;
            color: #fff;
            text-align: center;
            padding: 3rem 2rem;
            font-size: 0.9rem;
            position: relative;
            z-index: 2;
        }

        /* Animations */
        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Responsive Adjustments */
        @media (max-width: 1024px) {
            .hero {
                flex-direction: column;
                gap: 2rem;
                text-align: center;
            }
            
            .hero-illustration {
                order: -1;
                height: 300px;
                width: 100%;
            }
            
            .main-title, .hero-text {
                transform: translateY(30px);
                animation: fadeInUp 1s ease-out forwards;
            }
        }

        @media (max-width: 768px) {
            .main-title {
                font-size: 2.5rem;
            }
            
            .hero {
                padding: 8rem 1.5rem 3rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .nav {
                gap: 0.3rem;
            }
            
            .nav-item a {
                padding: 0.5rem 0.8rem;
                font-size: 0.85rem;
            }
            
            .nav-item.login a {
                padding: 0.5rem 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header-container">
        <div class="header-content">
            <h1 class="logo">Edu<span>link</span></h1>
            <nav class="nav">
                <div class="nav-indicator"></div>
                <div class="nav-item active" data-target="home"><a href="#home">Home</a></div>
                <div class="nav-item" data-target="features"><a href="#features">Features</a></div>
                <div class="nav-item" data-target="solutions"><a href="#solutions">Solutions</a></div>
                <div class="nav-item" data-target="contact"><a href="#contact">Contact</a></div>
                <div class="nav-item login" data-target="login">
                    <a href="loggin_in">Login</a>
                </div>
                
            </nav>
        </div>
    </div>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-content">
            <h1 class="main-title">Transform Education with <span style="color:orange;">Smart Technology</span></h1>
            <p class="hero-text">ClassConnect integrates course scheduling, student tracking, and faculty collaboration into one seamless platform with AI-powered insights.</p>
        </div>
        <div class="hero-illustration"></div>
        <div class="section-divider"></div>
    </section>

    <!-- Features Section -->
    <section class="zoom-section" id="features">
        <div class="cards-section">
            <h2 class="section-title">Key Features</h2>
            <div class="cards-container">
                <!-- Card 1 -->
                <div class="card">
                    <div class="card-image">
                        📊
                    </div>
                    <div class="card-content">
                        <h3 class="card-title">Real-Time Analytics</h3>
                        <p class="card-text">Monitor student performance with our advanced analytics dashboard and predictive insights.</p>
                    </div>
                </div>
                
                <!-- Card 2 -->
                <div class="card">
                    <div class="card-image">
                        🗓️
                    </div>
                    <div class="card-content">
                        <h3 class="card-title">Smart Scheduling</h3>
                        <p class="card-text">AI-optimized class scheduling that balances resources and constraints.</p>
                    </div>
                </div>
                
                <!-- Card 3 -->
                <div class="card">
                    <div class="card-image">
                        💬
                    </div>
                    <div class="card-content">
                        <h3 class="card-title">Communication Hub</h3>
                        <p class="card-text">Integrated messaging system connecting all campus stakeholders.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Solutions Section -->
    <section class="zoom-section" id="solutions">
        <div class="cards-section">
            <h2 class="section-title">Complete Solutions</h2>
            <div class="cards-container">
                <!-- Card 1 -->
                <div class="card">
                    <div class="card-image">
                        🎓
                    </div>
                    <div class="card-content">
                        <h3 class="card-title">Student Success</h3>
                        <p class="card-text">Comprehensive tools to track and enhance student learning outcomes.</p>
                    </div>
                </div>
                
                <!-- Card 2 -->
                <div class="card">
                    <div class="card-image">
                        👩‍🏫
                    </div>
                    <div class="card-content">
                        <h3 class="card-title">Faculty Tools</h3>
                        <p class="card-text">Everything educators need to deliver exceptional instruction.</p>
                    </div>
                </div>
                
                <!-- Card 3 -->
                <div class="card">
                    <div class="card-image">
                        🏫
                    </div>
                    <div class="card-content">
                        <h3 class="card-title">Administration</h3>
                        <p class="card-text">Streamlined operations for efficient campus management.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer" id="contact">
        <p>© 2023 Edulink - ClassConnect. All rights reserved.</p>
        <p>www.edulink.com/classconnect</p>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.11.4/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.11.4/ScrollTrigger.min.js"></script>
    <script>
        // Initialize GSAP ScrollTrigger
        gsap.registerPlugin(ScrollTrigger);
        
        // Navigation indicator animation
        const navItems = document.querySelectorAll('.nav-item');
        const navIndicator = document.querySelector('.nav-indicator');
        
        function updateNavIndicator(target) {
            const activeItem = document.querySelector(`.nav-item[data-target="${target}"]`);
            if (activeItem) {
                const { offsetLeft, offsetWidth } = activeItem.querySelector('a');
                gsap.to(navIndicator, {
                    left: offsetLeft,
                    width: offsetWidth,
                    duration: 0.3,
                    ease: "power2.out"
                });
            }
        }
        
        // Set initial active nav
        updateNavIndicator('home');
        
        // Navigation click handler
        navItems.forEach(item => {
            item.addEventListener('click', function() {
                navItems.forEach(i => i.classList.remove('active'));
                this.classList.add('active');
                updateNavIndicator(this.dataset.target);
            });
        });
        
        // Scroll animations
        document.querySelectorAll('.section-title').forEach(el => {
            ScrollTrigger.create({
                trigger: el,
                start: "top 80%",
                onEnter: () => el.classList.add('animate')
            });
        });
        
        document.querySelectorAll('.card').forEach((card, i) => {
            ScrollTrigger.create({
                trigger: card,
                start: "top 80%",
                onEnter: () => {
                    card.classList.add('animate');
                }
            });
        });
        
        document.querySelectorAll('.zoom-section').forEach(section => {
            ScrollTrigger.create({
                trigger: section,
                start: "top bottom",
                onEnter: () => section.classList.add('animate'),
                onLeaveBack: () => section.classList.remove('animate')
            });
        });
        
        // Update nav indicator on scroll
        const sections = document.querySelectorAll('section[id], footer[id]');
        
        window.addEventListener('scroll', function() {
            let current = '';
            
            sections.forEach(section => {
                const sectionTop = section.offsetTop;
                const sectionHeight = section.offsetHeight;
                if (pageYOffset >= sectionTop - 200) {
                    current = section.getAttribute('id');
                }
            });
            
            navItems.forEach(item => {
                item.classList.remove('active');
                if (item.dataset.target === current) {
                    item.classList.add('active');
                    updateNavIndicator(current);
                }
            });
            
            // Header effect
            const header = document.querySelector('.header-container');
            if (window.scrollY > 50) {
                header.style.boxShadow = '0 4px 20px rgba(0,0,0,0.1)';
                header.style.backdropFilter = 'blur(10px)';
                header.style.background = 'rgba(255,255,255,0.96)';
            } else {
                header.style.boxShadow = 'none';
                header.style.backdropFilter = 'none';
                header.style.background = '#fff';
            }
        });
        
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    window.scrollTo({
                        top: target.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>
</html>
