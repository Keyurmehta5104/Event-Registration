<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // ✅ Always before any echo or HTML
}
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>EventUniverse | Premier Event Management</title>
    <meta name="description" content="Professional event management services for weddings, corporate events, birthdays and more">
    
   
    <link rel="icon" href="favicon.ico" type="image/x-icon">

   
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" />

    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">

    
    <style>
      :root {
        --primary: #ff4d6d;
        --primary-dark: #e73370;
        --secondary: #4361ee;
        --dark: #212529;
        --light: #f8f9fa;
        --gray: #6c757d;
        --light-gray: #e9ecef;
        --transition: all 0.3s ease;
        --shadow: 0 10px 20px rgba(0,0,0,0.1);
        --radius: 12px;
      }
      
      * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
      }
      
      body {
        background-color: var(--light);
        color: var(--dark);
        line-height: 1.6;
        overflow-x: hidden;
      }
      
      h1, h2, h3, h4 {
        font-family: 'Playfair Display', serif;
        font-weight: 600;
      }
      
      .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
      }
      
      section {
        padding: 80px 0;
      }
      
      .heading {
        text-align: center;
        margin-bottom: 60px;
        position: relative;
      }
      
      .heading span {
        color: var(--primary);
      }
      
      .heading::after {
        content: '';
        position: absolute;
        bottom: -15px;
        left: 50%;
        transform: translateX(-50%);
        width: 80px;
        height: 4px;
        background: var(--primary);
        border-radius: 2px;
      }
      
      .btn {
        display: inline-block;
        padding: 12px 30px;
        background: var(--primary);
        color: white;
        border: none;
        border-radius: 50px;
        cursor: pointer;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 1px;
        transition: var(--transition);
        text-decoration: none;
        box-shadow: 0 4px 15px rgba(255, 77, 109, 0.3);
      }
      
      .btn:hover {
        background: var(--primary-dark);
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(255, 77, 109, 0.4);
      }
      
      .btn-outline {
        background: transparent;
        border: 2px solid var(--primary);
        color: var(--primary);
        box-shadow: none;
      }
      
      .btn-outline:hover {
        background: var(--primary);
        color: white;
      }
      
      /* Header Styles */
      .header {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        padding: 20px 0;
        z-index: 1000;
        transition: var(--transition);
        background: rgba(255, 255, 255, 0.95);
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      }
      
      .header.scrolled {
        padding: 15px 0;
        background: rgba(255, 255, 255, 0.98);
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
      }
      
      .logo {
        font-size: 28px;
        font-weight: 700;
        color: var(--dark);
        text-decoration: none;
        font-family: 'Playfair Display', serif;
      }
      
      .logo span {
        color: var(--primary);
      }
      
      .navbar {
        display: flex;
        align-items: center;
      }
      
      .navbar a {
        margin-left: 30px;
        color: var(--dark);
        text-decoration: none;
        font-weight: 500;
        text-transform: capitalize;
        position: relative;
        transition: var(--transition);
      }
      
      .navbar a:hover,
      .navbar a.active {
        color: var(--primary);
      }
      
      .navbar a::after {
        content: '';
        position: absolute;
        bottom: -5px;
        left: 0;
        width: 0;
        height: 2px;
        background: var(--primary);
        transition: var(--transition);
      }
      
      .navbar a:hover::after,
      .navbar a.active::after {
        width: 100%;
      }
      
      #menu-bars {
        font-size: 24px;
        color: var(--dark);
        cursor: pointer;
        display: none;
      }
      
      /* Hero Section */
      .hero {
        height: 100vh;
        display: flex;
        align-items: center;
        position: relative;
        overflow: hidden;
        background: linear-gradient(135deg, rgba(0,0,0,0.7), rgba(0,0,0,0.3)), url('https://images.unsplash.com/photo-1511578314322-379afb476865?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80') no-repeat center center/cover;
        color: white;
      }
      
      .hero::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 100px;
        background: linear-gradient(to top, var(--light), transparent);
        z-index: 1;
      }
      
      .hero-content {
        max-width: 600px;
        z-index: 2;
      }
      
      .hero h1 {
        font-size: 3.5rem;
        margin-bottom: 20px;
        line-height: 1.2;
      }
      
      .hero p {
        font-size: 1.1rem;
        margin-bottom: 30px;
        opacity: 0.9;
      }
      
      .hero-buttons {
        display: flex;
        gap: 15px;
      }
      
      .hero-buttons .btn {
        padding: 15px 35px;
      }
      
      .hero-buttons .btn-outline {
        color: white;
        border-color: white;
      }
      
      .hero-buttons .btn-outline:hover {
        background: white;
        color: var(--primary);
      }
      
      /* Stats Section */
      .stats {
        background: var(--primary);
        color: white;
        padding: 60px 0;
      }
      
      .stats-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 30px;
        text-align: center;
      }
      
      .stat-item {
        padding: 20px;
      }
      
      .stat-number {
        font-size: 3rem;
        font-weight: 700;
        margin-bottom: 10px;
        font-family: 'Playfair Display', serif;
      }
      
      .stat-text {
        font-size: 1.1rem;
        opacity: 0.9;
      }
      
      /* Services Section */
      .services {
        background: white;
      }
      
      .services .box-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
      }
      
      .services .box {
        background: var(--light);
        padding: 40px 30px;
        border-radius: var(--radius);
        text-align: center;
        transition: var(--transition);
        box-shadow: var(--shadow);
      }
      
      .services .box:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.1);
      }
      
      .services .box i {
        font-size: 3rem;
        color: var(--primary);
        margin-bottom: 20px;
      }
      
      .services .box h3 {
        font-size: 1.5rem;
        margin-bottom: 15px;
      }
      
      .services .box p {
        color: var(--gray);
      }
      
      
      .about {
        background: var(--light);
      }
      
      .about .row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 40px;
      }
      
      .about .image {
        flex: 1 1 45%;
        border-radius: var(--radius);
        overflow: hidden;
        box-shadow: var(--shadow);
      }
      
      .about .image img {
        width: 100%;
        height: auto;
        display: block;
        transition: var(--transition);
      }
      
      .about .image:hover img {
        transform: scale(1.05);
      }
      
      .about .content {
        flex: 1 1 45%;
      }
      
      .about .content h3 {
        font-size: 2rem;
        margin-bottom: 20px;
        color: var(--dark);
      }
      
      .about .content p {
        margin-bottom: 15px;
        color: var(--gray);
      }
      
      .about .content .features {
        margin: 20px 0;
      }
      
      .about .content .features li {
        margin-bottom: 10px;
        list-style: none;
        display: flex;
        align-items: center;
      }
      
      .about .content .features li i {
        color: var(--primary);
        margin-right: 10px;
      }
      
      
      .gallery {
        background: white;
      }
      
      .gallery .swiper {
        padding: 30px 0 60px;
      }
      
      .gallery .swiper-slide {
        overflow: hidden;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        height: 350px;
      }
      
      .gallery .swiper-slide img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: var(--transition);
      }
      
      .gallery .swiper-slide:hover img {
        transform: scale(1.1);
      }
      
      
      .pricing {
        background: var(--light);
      }
      
      .pricing .box-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
      }
      
      .pricing .box {
        background: white;
        padding: 40px;
        border-radius: var(--radius);
        text-align: center;
        transition: var(--transition);
        box-shadow: var(--shadow);
        position: relative;
        overflow: hidden;
      }
      
      .pricing .box:hover {
        transform: translateY(-10px);
      }
      
      .pricing .box.popular {
        border: 2px solid var(--primary);
      }
      
      .pricing .box.popular::before {
        content: 'Most Popular';
        position: absolute;
        top: 20px;
        right: -40px;
        background: var(--primary);
        color: white;
        padding: 5px 40px;
        transform: rotate(45deg);
        font-size: 0.8rem;
        font-weight: 600;
      }
      
      .pricing .box h3 {
        font-size: 1.5rem;
        margin-bottom: 20px;
      }
      
      .pricing .box .price {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 20px;
      }
      
      .pricing .box .price span {
        font-size: 1rem;
        color: var(--gray);
      }
      
      .pricing .box ul {
        margin-bottom: 30px;
      }
      
      .pricing .box ul li {
        margin-bottom: 10px;
        color: var(--gray);
        display: flex;
        align-items: center;
        justify-content: center;
      }
      
      .pricing .box ul li i {
        color: var(--primary);
        margin-right: 8px;
      }
      
      
      .testimonials {
        background: url('https://images.unsplash.com/photo-1492684223066-81342ee5ff30?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80') no-repeat center center/cover;
        position: relative;
        color: white;
      }
      
      .testimonials::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 77, 109, 0.2);
      }
      
      .testimonials .heading {
        color: white;
        position: relative;
      }
      
      .testimonials .heading::after {
        background: white;
      }
      
      .testimonials .swiper {
        padding: 30px 0 60px;
      }
      
      .testimonials .swiper-slide {
        background: rgba(255,255,255,0.1);
        backdrop-filter: blur(10px);
        padding: 30px;
        border-radius: var(--radius);
        border: 1px solid rgba(255,255,255,0.2);
      }
      
      .testimonials .user {
        display: flex;
        align-items: center;
        margin-bottom: 20px;
      }
      
      .testimonials .user img {
        width: 70px;
        height: 70px;
        border-radius: 50%;
        object-fit: cover;
        margin-right: 15px;
        border: 3px solid var(--primary);
      }
      
      .testimonials .user-info h3 {
        font-size: 1.2rem;
        margin-bottom: 5px;
      }
      
      .testimonials .user-info .stars {
        color: var(--primary);
        margin-bottom: 5px;
      }
      
      .testimonials .user-info span {
        font-size: 0.9rem;
        opacity: 0.8;
      }
      
      .testimonials p {
        font-style: italic;
      }
      
      
      .contact {
        background: white;
      }
      
      .contact .container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 40px;
      }
      
      .contact-info {
        margin-bottom: 30px;
      }
      
      .contact-info h3 {
        font-size: 1.5rem;
        margin-bottom: 20px;
      }
      
      .contact-info p {
        margin-bottom: 15px;
        color: var(--gray);
      }
      
      .contact-info .info-item {
        display: flex;
        align-items: flex-start;
        margin-bottom: 20px;
      }
      
      .contact-info .info-item i {
        font-size: 1.2rem;
        color: var(--primary);
        margin-right: 15px;
        margin-top: 5px;
      }
      
      .contact-info .info-item div h4 {
        font-size: 1.1rem;
        margin-bottom: 5px;
      }
      
      .contact-info .info-item div p {
        margin: 0;
      }
      
      .contact-info .social-links {
        display: flex;
        gap: 15px;
        margin-top: 30px;
      }
      
      .contact-info .social-links a {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        background: var(--light);
        color: var(--dark);
        border-radius: 50%;
        transition: var(--transition);
      }
      
      .contact-info .social-links a:hover {
        background: var(--primary);
        color: white;
        transform: translateY(-5px);
      }
      
      .contact-form {
        background: var(--light);
        padding: 30px;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
      }
      
      .contact-form h3 {
        font-size: 1.5rem;
        margin-bottom: 20px;
      }
      
      .input-group {
        margin-bottom: 20px;
      }
      
      .input-group input,
      .input-group textarea {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid var(--light-gray);
        border-radius: var(--radius);
        font-size: 1rem;
        transition: var(--transition);
      }
      
      .input-group input:focus,
      .input-group textarea:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(255, 77, 109, 0.2);
      }
      
      .input-group textarea {
        min-height: 150px;
        resize: vertical;
      }
      
      .form-row {
        display: flex;
        gap: 20px;
      }
      
      .form-row .input-group {
        flex: 1;
      }
      
      
      .footer {
        background: var(--dark);
        color: white;
        padding: 80px 0 30px;
      }
      
      .footer .container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 40px;
        margin-bottom: 60px;
      }
      
      .footer-col h3 {
        font-size: 1.3rem;
        margin-bottom: 25px;
        position: relative;
      }
      
      .footer-col h3::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 0;
        width: 50px;
        height: 2px;
        background: var(--primary);
      }
      
      .footer-col p {
        margin-bottom: 20px;
        opacity: 0.8;
      }
      
      .footer-col ul li {
        margin-bottom: 15px;
        list-style: none;
      }
      
      .footer-col ul li a {
        color: white;
        opacity: 0.8;
        transition: var(--transition);
        text-decoration: none;
        display: flex;
        align-items: center;
      }
      
      .footer-col ul li a:hover {
        opacity: 1;
        color: var(--primary);
        transform: translateX(5px);
      }
      
      .footer-col ul li a i {
        margin-right: 10px;
        font-size: 0.9rem;
      }
      
      .footer-bottom {
        text-align: center;
        padding-top: 30px;
        border-top: 1px solid rgba(255,255,255,0.1);
      }
      
      .footer-bottom p {
        opacity: 0.7;
        font-size: 0.9rem;
      }
      
      
      .back-to-top {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        background: var(--primary);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        cursor: pointer;
        opacity: 0;
        visibility: hidden;
        transition: var(--transition);
        z-index: 999;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
      }
      
      .back-to-top.active {
        opacity: 1;
        visibility: visible;
      }
      
      .back-to-top:hover {
        background: var(--primary-dark);
        transform: translateY(-5px);
      }
      
      
      @media (max-width: 992px) {
        .hero h1 {
          font-size: 2.8rem;
        }
        
        section {
          padding: 60px 0;
        }
      }
      
      @media (max-width: 768px) {
        #menu-bars {
          display: block;
        }
        
        .navbar {
          position: fixed;
          top: 80px;
          left: -100%;
          width: 100%;
          background: white;
          flex-direction: column;
          align-items: flex-start;
          padding: 20px;
          box-shadow: 0 10px 20px rgba(0,0,0,0.1);
          transition: var(--transition);
        }
        
        .navbar.active {
          left: 0;
        }
        
        .navbar a {
          margin: 10px 0;
          padding: 10px 0;
        }
        
        .hero h1 {
          font-size: 2.5rem;
        }
        
        .hero-buttons {
          flex-direction: column;
          gap: 10px;
        }
        
        .form-row {
          flex-direction: column;
          gap: 0;
        }
      }
      
      @media (max-width: 576px) {
        .hero h1 {
          font-size: 2rem;
        }
        
        .heading {
          font-size: 2rem;
          margin-bottom: 40px;
        }
        
        section {
          padding: 50px 0;
        }
      }
    </style>

  </head>
  <body>
   
    <header class="header">
      <div class="container">
        <a href="#" class="logo"><span>Event</span>Universe</a>

        <nav class="navbar">
          <a href="#home" class="active">Home</a>
          <a href="#services">Services</a>
          <a href="#about">About</a>
          <a href="#gallery">Gallery</a>
          <a href="#pricing">Pricing</a>
          <a href="#testimonials">Testimonials</a>
          <a href="#contact">Contact</a>
        </nav>

        <div id="menu-bars" class="fas fa-bars"></div>
      </div>
    </header>

    
    <section class="hero" id="home">
      <div class="container">
        <div class="hero-content">
          <h1>Create Unforgettable Events With Us</h1>
          <p>From intimate gatherings to grand celebrations, we bring your vision to life with precision and creativity.</p>
          <div class="hero-buttons">
            <a href="register.html" class="btn">Get Started</a>
            <a href="login.html" class="btn">Login</button>
            <a href="#contact" class="btn btn-outline">Contact Us</a>
          </div>
        </div>
      </div>
    </section>

    
    <section class="stats">
      <div class="container">
        <div class="stats-container">
          <div class="stat-item">
            <div class="stat-number">500+</div>
            <div class="stat-text">Events Organized</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">98%</div>
            <div class="stat-text">Client Satisfaction</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">50+</div>
            <div class="stat-text">Venue Partners</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">15</div>
            <div class="stat-text">Awards Won</div>
          </div>
        </div>
      </div>
    </section>

    
    <section class="services" id="services">
      <div class="container">
        <h1 class="heading">Our <span>Services</span></h1>
        
        <div class="box-container">
          <div class="box">
            <i class="fa-solid fa-location-dot"></i>
            <h3>Venue Selection</h3>
            <p>We partner with the finest venues to match your event's style, size and budget requirements perfectly.</p>
          </div>

          <div class="box">
            <i class="fa-solid fa-calendar-check"></i>
            <h3>Event Planning</h3>
            <p>Comprehensive planning services from concept development to flawless execution of your event.</p>
          </div>

          <div class="box">
            <i class="fa-solid fa-utensils"></i>
            <h3>Catering Services</h3>
            <p>Gourmet catering options with customizable menus to delight your guests' palates.</p>
          </div>

          <div class="box">
            <i class="fa-solid fa-photo-film"></i>
            <h3>Photography & Video</h3>
            <p>Professional photography and videography to capture every special moment of your event.</p>
          </div>

          <div class="box">
            <i class="fa-solid fa-music"></i>
            <h3>Entertainment</h3>
            <p>Curated entertainment options including live bands, DJs, performers and more.</p>
          </div>

          <div class="box">
            <i class="fa-solid fa-bell-concierge"></i>
            <h3>Full Coordination</h3>
            <p>End-to-end event coordination ensuring every detail is executed perfectly on your big day.</p>
          </div>
        </div>
      </div>
    </section>

    
    <section class="about" id="about">
      <div class="container">
        <h1 class="heading"><span>About</span> Us</h1>
        
        <div class="row">
          <div class="image">
            <img src="https://images.unsplash.com/photo-1492681290082-e932832941e6?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2071&q=80" alt="About EventUniverse">
          </div>

          <div class="content">
            <h3>We Create Extraordinary Experiences</h3>
            <p>
              Founded in 2015, EventUniverse has grown from a small event planning team to one of the most sought-after event management companies in the region. Our passion for creating memorable experiences drives everything we do.
            </p>
            <p>
              We believe that every event tells a story, and we're dedicated to making yours unforgettable. Whether it's a wedding, corporate event, or private celebration, we bring creativity, precision, and passion to every detail.
            </p>
            <div class="features">
              <ul>
                <li><i class="fas fa-check-circle"></i> 100+ satisfied clients annually</li>
                <li><i class="fas fa-check-circle"></i> Award-winning event designs</li>
                <li><i class="fas fa-check-circle"></i> Dedicated professional team</li>
                <li><i class="fas fa-check-circle"></i> Stress-free planning process</li>
              </ul>
            </div>
            <a  class="btn">Learn More</a>
          </div>
        </div>
      </div>
    </section>


<link
  rel="stylesheet"
  href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"
/>


<link
  rel="stylesheet"
  href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css"
/>

<style>
  .gallery {
    padding: 80px 20px;
    background: #f9f9fb;
  }

  .gallery .heading {
    text-align: center;
    font-size: 2.5rem;
    margin-bottom: 30px;
    color: #333;
  }

  .gallery .heading span {
    color: #4CAF50;
  }

  .gallery .swiper {
    padding-bottom: 40px;
  }

  .gallery .swiper-slide {
    overflow: hidden;
    border-radius: 12px;
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
  }

  .gallery .swiper-slide:hover {
    transform: scale(1.05);
  }

  .gallery .swiper-slide img {
    width: 100%;
    height: 250px;
    object-fit: cover;
    display: block;
    cursor: pointer;
  }

  .swiper-button-next,
  .swiper-button-prev {
    color: #4CAF50;
  }

  .swiper-pagination-bullet {
    background: #4CAF50;
  }
</style>


<section class="gallery" id="gallery" style="padding: 80px 20px; background: #f0f4f8;">
  <div class="container">
    <h1 class="heading" style="text-align: center; font-size: 2.5rem; margin-bottom: 30px; color: #333;">
      Our <span style="color: rgba(255, 77, 110, 0.94);">Gallery</span>
    </h1>

    <div class="gallery-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">

      
      <div class="gallery-item" style="overflow: hidden; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15); transition: transform 0.3s;">
        <a href="images\gallery6.jpg" class="glightbox">
          <img src="images\gallery6.jpg" alt="Wedding Ceremony"
            style="width: 100%; height: 250px; object-fit: cover;">
        </a>
      </div>

      
      <div class="gallery-item" style="overflow: hidden; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15); transition: transform 0.3s;">
        <a href="images\gallery1.jpg" class="glightbox">
          <img src="images\gallery1.jpg" alt="Birthday Party"
            style="width: 100%; height: 250px; object-fit: cover;">
        </a>
      </div>

      
      <div class="gallery-item" style="overflow: hidden; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15); transition: transform 0.3s;">
        <a href="images\gallery2.jpg" class="glightbox">
          <img src="images\gallery2.jpg" alt="Corporate Event"
            style="width: 100%; height: 250px; object-fit: cover;">
        </a>
      </div>

      
      <div class="gallery-item" style="overflow: hidden; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15); transition: transform 0.3s;">
        <a href="images\gallery3.jpg" class="glightbox">
          <img src="images\gallery3.jpg" alt="Live Concert"
            style="width: 100%; height: 250px; object-fit: cover;">
        </a>
      </div>

      
      <div class="gallery-item" style="overflow: hidden; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15); transition: transform 0.3s;">
        <a href="images\gallery4.jpg" class="glightbox">
          <img src="images\gallery4.jpg" alt="Outdoor Event"
            style="width: 100%; height: 250px; object-fit: cover;">
        </a>
      </div>

      
      <div class="gallery-item" style="overflow: hidden; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15); transition: transform 0.3s;">
        <a href="images\gallery5.jpg" class="glightbox">
          <img src="images\gallery5.jpg" alt="Cultural Festival"
            style="width: 100%; height: 250px; object-fit: cover;">
        </a>
      </div>

    </div>
  </div>
</section>


<script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>


<script>
  const lightbox = GLightbox({
    selector: ".glightbox",
    touchNavigation: true,
    loop: true,
  });

  const galleryItems = document.querySelectorAll('.gallery-item');
  galleryItems.forEach(item => {
    item.addEventListener('mouseenter', () => {
      item.style.transform = 'scale(1.05)';
    });
    item.addEventListener('mouseleave', () => {
      item.style.transform = 'scale(1)';
    });
  });
</script>




<section class="pricing" id="pricing" style="padding-top: 50px;">
  <div class="container">
    <h1 class="heading">Our <span>Pricing</span></h1>

    <div class="box-container">
      <div class="box">
        <h3>Basic Package</h3>
        <div class="price">₹15,000 <span>/ event</span></div>
        <ul>
          <li><i class="fas fa-check"></i> Venue selection assistance</li>
          <li><i class="fas fa-check"></i> Basic decoration</li>
          <li><i class="fas fa-check"></i> Catering coordination</li>
          <li><i class="fas fa-times"></i> Photography services</li>
          <li><i class="fas fa-times"></i> Entertainment arrangement</li>
        </ul>
        <button class="btn">Book Now</button>
      </div>

      <div class="box popular">
        <h3>Standard Package</h3>
        <div class="price">₹35,000 <span>/ event</span></div>
        <ul>
          <li><i class="fas fa-check"></i> Full venue selection</li>
          <li><i class="fas fa-check"></i> Premium decoration</li>
          <li><i class="fas fa-check"></i> Catering management</li>
          <li><i class="fas fa-check"></i> Professional photography</li>
          <li><i class="fas fa-times"></i> Entertainment arrangement</li>
        </ul>
        <button class="btn">Book Now</button>
      </div>

      <div class="box">
        <h3>Premium Package</h3>
        <div class="price">₹75,000 <span>/ event</span></div>
        <ul>
          <li><i class="fas fa-check"></i> Luxury venue selection</li>
          <li><i class="fas fa-check"></i> Custom theme design</li>
          <li><i class="fas fa-check"></i> Gourmet catering</li>
          <li><i class="fas fa-check"></i> Professional photo & video</li>
          <li><i class="fas fa-check"></i> Premium entertainment</li>
        </ul>
        <button class="btn">Book Now</button>
      </div>
    </div>
  </div>
</section>




<section class="testimonials" id="testimonials" style="
  position: relative;
  padding: 80px 20px;
  background: url('images/testimonial-bg.jpg') center/cover no-repeat;
  color: #fff;">
  
  <div style="
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background-color: rgba(0, 0, 0, 0.34);
    z-index: 1;"></div>

  
  <div class="container" style="max-width: 1200px; margin: auto; position: relative; z-index: 2;">
    <h1 class="heading" style="text-align: center; font-size: 3rem; color: #fff; margin-bottom: 50px;">
      Client <span style="color: rgba(255, 77, 110, 0.94);">Testimonials</span>
    </h1>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px;">
      
      
      <div style="
        background: #fff;
        color: #333;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
      " onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 12px 25px rgba(0,0,0,0.3)'" onmouseout="this.style.transform='none'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.2)'">
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          <img src="images\man.png" alt="Client" style="width: 60px; height: 60px; border-radius: 50%; margin-right: 15px; object-fit: cover;">
          <div>
            <h3 style="margin: 0;">Keyur Mehta</h3>
            <small style="color: #777;">Wedding Client</small><br>
            <span style="color: #FFC107;">★★★★★</span>
          </div>
        </div>
        <p style="font-style: italic;">"EventUniverse made our wedding day absolutely magical. Their attention to detail and seamless coordination allowed us to enjoy every moment without stress. Highly recommend!"</p>
      </div>

      <div style="background: #fff; color: #333; padding: 30px; border-radius: 15px; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 12px 25px rgba(0,0,0,0.3)'" onmouseout="this.style.transform='none'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.2)'">
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          <img src="images\woman.png" alt="Client" style="width: 60px; height: 60px; border-radius: 50%; margin-right: 15px;">
          <div>
            <h3 style="margin: 0;">Heer Vora</h3>
            <small style="color: #777;">Corporate Event</small><br>
            <span style="color: #FFC107;">★★★★★</span>
          </div>
        </div>
        <p style="font-style: italic;">"We've worked with EventUniverse for three annual conferences now, and they consistently deliver exceptional results. Truly professional and creative."</p>
      </div>

      <div style="background: #fff; color: #333; padding: 30px; border-radius: 15px; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 12px 25px rgba(0,0,0,0.3)'" onmouseout="this.style.transform='none'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.2)'">
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          <img src="images\profile.png" alt="Client" style="width: 60px; height: 60px; border-radius: 50%; margin-right: 15px;">
          <div>
            <h3 style="margin: 0;">Harsh Nagar</h3>
            <small style="color: #777;">Birthday Event</small><br>
            <span style="color: #FFC107;">★★★★☆</span>
          </div>
        </div>
        <p style="font-style: italic;">"My son's birthday was amazing thanks to their creative themes and coordination. Everyone had fun and it was beautifully managed."</p>
      </div>

      <div style="background: #fff; color: #333; padding: 30px; border-radius: 15px; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 12px 25px rgba(0,0,0,0.3)'" onmouseout="this.style.transform='none'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.2)'">
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          <img src="images\woman11.png" alt="Client" style="width: 60px; height: 60px; border-radius: 50%; margin-right: 15px;">
          <div>
            <h3 style="margin: 0;">Riya Kalavadiya</h3>
            <small style="color: #777;">Engagement</small><br>
            <span style="color: #FFC107;">★★★★★</span>
          </div>
        </div>
        <p style="font-style: italic;">"Their decor and planning exceeded expectations. Elegant, timely, and just perfect for our engagement party!"</p>
      </div>

      <div style="background: #fff; color: #333; padding: 30px; border-radius: 15px; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 12px 25px rgba(0,0,0,0.3)'" onmouseout="this.style.transform='none'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.2)'">
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          <img src="images\man-in-suit-and-tie.png" alt="Client" style="width: 60px; height: 60px; border-radius: 50%; margin-right: 15px;">
          <div>
            <h3 style="margin: 0;">Kirtan Maniar</h3>
            <small style="color: #777;">Concert Event</small><br>
            <span style="color: #FFC107;">★★★★☆</span>
          </div>
        </div>
        <p style="font-style: italic;">"Handled everything from artist bookings to stage design. Very satisfied with the outcome and crowd loved it."</p>
      </div>

      <div style="background: #fff; color: #333; padding: 30px; border-radius: 15px; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 12px 25px rgba(0,0,0,0.3)'" onmouseout="this.style.transform='none'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.2)'">
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          <img src="images\smiling man.jpg" alt="Client" style="width: 60px; height: 60px; border-radius: 50%; margin-right: 15px;">
          <div>
            <h3 style="margin: 0;">Keval Mehta</h3>
            <small style="color: #777;">Corporate Meeting</small><br>
            <span style="color: #FFC107;">★★★★★</span>
          </div>
        </div>
        <p style="font-style: italic;">"Their gathering to acknowledge and celebrate the hard work and dedication of the individuals who make corporate events successful."</p>
      </div>

    </div>
  </div>
</section>

      </iframe>
      </div>

    </div>
  </div>
  

<section id="contact" style="display: flex; min-height: 100vh; font-family: 'Segoe UI', sans-serif;">
 
  <div style="flex: 1; background: #ff4b5c; padding: 60px; display: flex; flex-direction: column; justify-content: center; color: white;">
    <div style="max-width: 500px; margin: 0 auto;">
      <h1 style="font-size: 3rem; margin-bottom: 20px; font-weight: 700;">Let's Connect</h1>
      <p style="font-size: 1.1rem; margin-bottom: 40px; line-height: 1.6;">
        Have questions or want to discuss your next event? We're here to help you create unforgettable experiences.
      </p>
      
      <div style="margin-bottom: 30px;">
        <div style="display: flex; align-items: center; margin-bottom: 20px;">
          <div style="width: 50px; height: 50px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 20px;">
            <i class="fas fa-phone" style="font-size: 1.2rem;"></i>
          </div>
          <div>
            <h3 style="margin-bottom: 5px; font-weight: 600;">Call Us</h3>
            <p style="margin: 0;">+91 88668 61775</p>
            <p style="margin: 0;">+91 72840 62909</p>
          </div>
        </div>
        
        <div style="display: flex; align-items: center; margin-bottom: 20px;">
          <div style="width: 50px; height: 50px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 20px;">
            <i class="fas fa-envelope" style="font-size: 1.2rem;"></i>
          </div>
          <div>
            <h3 style="margin-bottom: 5px; font-weight: 600;">Email Us</h3>
            <p style="margin: 0;">info@eventuniverse.com</p>
          </div>
        </div>
        
        <div style="display: flex; align-items: center;">
          <div style="width: 50px; height: 50px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 20px;">
            <i class="fas fa-map-marker-alt" style="font-size: 1.2rem;"></i>
          </div>
          <div>
            <h3 style="margin-bottom: 5px; font-weight: 600;">Visit Us</h3>
            <p style="margin: 0;">Marwadi University, Rajkot</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  
  <div style="flex: 1; position: relative;">
   <iframe src="https://www.google.com/maps/embed?pb=!1m16!1m12!1m3!1d3689.631323345676!2d70.79462937529452!3d22.367545529638345!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!2m1!1smarwadi%20university!5e0!3m2!1sen!2sin!4v1752147856159!5m2!1sen!2sin" width="700" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
  </div>

  
  <div style="display: none; width: 100%; padding: 40px 20px; background: #f9f9f9;">
    <h1 style="text-align: center; font-size: 2.5rem; margin-bottom: 30px; color: #333;">
      Get in <span style="color: #ff4b5c;">Touch</span>
    </h1>
    
    <div style="background: white; padding: 30px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 30px;">
      <h2 style="margin-bottom: 20px; font-size: 1.5rem;">Contact Information</h2>
      
      <div style="margin-bottom: 25px;">
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          <i class="fas fa-phone" style="color: #ff4b5c; font-size: 1.2rem; margin-right: 15px;"></i>
          <h3 style="margin: 0; font-size: 1.1rem;">Phone</h3>
        </div>
        <p style="margin: 5px 0 0 32px; color: #555;">+91 88668 61775</p>
        <p style="margin: 0 0 0 32px; color: #555;">+91 72840 62909</p>
      </div>
      
      <div style="margin-bottom: 25px;">
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          <i class="fas fa-envelope" style="color: #ff4b5c; font-size: 1.2rem; margin-right: 15px;"></i>
          <h3 style="margin: 0; font-size: 1.1rem;">Email</h3>
        </div>
        <p style="margin: 5px 0 0 32px; color: #555;">info@eventuniverse.com</p>
      </div>
      
      <div>
        <div style="display: flex; align-items: center; margin-bottom: 15px;">
          <i class="fas fa-map-marker-alt" style="color: #ff4b5c; font-size: 1.2rem; margin-right: 15px;"></i>
          <h3 style="margin: 0; font-size: 1.1rem;">Address</h3>
        </div>
        <p style="margin: 5px 0 0 32px; color: #555;">Marwadi University, Rajkot</p>
      </div>
    </div>

  
    
    <div style="height: 300px; border-radius: 12px; overflow: hidden;">
      <iframe 
        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3708.850073523337!2d70.76317371432352!3d22.273386985346334!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3959ca74f0dd76f9%3A0x36f7b27a5cf9c6dc!2sMarwadi%20University!5e0!3m2!1sen!2sin!4v1652094131612!5m2!1sen!2sin" 
        width="100%" 
        height="100%" 
        style="border: none;" 
        allowfullscreen="" 
        loading="lazy" 
        referrerpolicy="no-referrer-when-downgrade">
      </iframe>
    </div>
  </div>
</section>
 
                <div class="contact-form">
                    <h3>Send Us a Message</h3>
                    <form>
                        <div class="form-row">
                            <div class="input-group">
                                <input type="text" placeholder="Your Name" required>
                            </div>
                            <div class="input-group">
                                <input type="email" placeholder="Your Email" required>
                            </div>
                        </div>
                        <div class="input-group">
                            <input type="text" placeholder="Subject">
                        </div>
                        <div class="input-group">
                            <textarea placeholder="Your Message" required></textarea>
                        </div>
                        <button type="submit" class="btn">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

<style>

  @media (max-width: 992px) {
    section#contact > div:first-child,
    section#contact > div:nth-child(2) {
      display: none;
    }
    section#contact > div:last-child {
      display: block;
    }
    section#contact {
      min-height: auto;
    }
  }
</style>
<?php include('footer.php'); ?>

<!-- =================== Footer Section =================== -->
<footer style="background-color: #222; color: white; padding: 60px 0 20px; font-family: 'Poppins', sans-serif;">
  <div style="max-width: 1200px; margin: auto; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 20px;">
    <div style="flex: 1; min-width: 220px;">
      <h3 style="border-bottom: 2px solid #e91e63; display: inline-block; padding-bottom: 5px;">About Us</h3>
      <p style="margin-top: 15px; color: #ccc;">
        EventUniverse is a premier event management company dedicated to creating unforgettable experiences through innovative design and flawless execution.
      </p>
      <div style="margin-top: 10px;">
        <a href="#" style="color: #e91e63; margin-right: 10px;"><i class="fab fa-facebook-f"></i></a>
        <a href="#" style="color: #e91e63; margin-right: 10px;"><i class="fab fa-twitter"></i></a>
        <a href="#" style="color: #e91e63; margin-right: 10px;"><i class="fab fa-instagram"></i></a>
        <a href="#" style="color: #e91e63;"><i class="fab fa-linkedin-in"></i></a>
      </div>
    </div>

    <div style="flex: 1; min-width: 160px;">
      <h3 style="border-bottom: 2px solid #e91e63; display: inline-block; padding-bottom: 10px;">Quick Links</h3>
      <ul style="list-style: none; padding: 0; margin-top: 15px;">
        <li><a href="#home" style="color: #ccc; text-decoration: none;">&rsaquo; Home</a></li>
        <li><a href="#about" style="color: #ccc; text-decoration: none;">&rsaquo; About Us</a></li>
        <li><a href="#services" style="color: #ccc; text-decoration: none;">&rsaquo; Services</a></li>
        <li><a href="#gallery" style="color: #ccc; text-decoration: none;">&rsaquo; Gallery</a></li>
        <li><a href="#contact" style="color: #ccc; text-decoration: none;">&rsaquo; Contact</a></li>
      </ul>
    </div>

    <div style="flex: 1; min-width: 180px;">
      <h3 style="border-bottom: 2px solid #e91e63; display: inline-block; padding-bottom: 5px;">Our Services</h3>
      <ul style="list-style: none; padding: 0; margin-top: 15px;">
        <li style="color: #ccc;">&rsaquo; Wedding Planning</li>
        <li style="color: #ccc;">&rsaquo; Corporate Events</li>
        <li style="color: #ccc;">&rsaquo; Birthday Parties</li>
        <li style="color: #ccc;">&rsaquo; Venue Selection</li>
        <li style="color: #ccc;">&rsaquo; Full Coordination</li>
      </ul>
    </div>

    <div style="flex: 1; min-width: 220px;">
      <h3 style="border-bottom: 2px solid #e91e63; display: inline-block; padding-bottom: 5px;">Newsletter</h3>
      <p style="margin-top: 15px; color: #ccc;">Subscribe to our newsletter for event tips, special offers, and updates.</p>
      <form style="margin-top: 10px;">
        <input type="email" placeholder="Your Email Address" style="padding: 8px; width: 100%; border: none; border-radius: 4px;" />
        <button type="submit" style="margin-top: 10px; width: 100%; padding: 10px; background-color: #e91e63; color: white; border: none; border-radius: 4px;">SUBSCRIBE</button>
      </form>
    </div>
  </div>
  <div style="text-align: center; color: #aaa; margin-top: 30px; font-size: 14px;">
    &copy; 2025 EventUniverse. All Rights Reserved | Designed with ❤ by EventUniverse Team.
  </div>
</footer>
<!-- =================== End Footer Section =================== -->
<?php include 'footer.php'; ?>

</body>
</html>