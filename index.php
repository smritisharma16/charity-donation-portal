<?php require_once 'includes/auth.php'; ?>
<?php session_start_secure(); ?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<main>
    <section id="home" class="hero">
        <h1>Empowering Communities Together</h1>
        <p>Join us in making a sustainable impact on the world.</p>
        <div class="cta-group">
            <a href="#causes" class="btn btn-primary">Explore Causes</a>
            <a href="#get-involved" class="btn btn-secondary">Become a Volunteer</a>
        </div>
    </section>

    <section id="mission" class="section">
        <h2>Our Mission</h2>
        <p>Our platform connects passionate individuals with meaningful causes, ensuring every contribution drives positive, lasting change.</p>
    </section>

    <section id="causes" class="section">
        <h2>Featured Causes</h2>
        <div class="causes-grid">
            <div class="cause">
                <h3>Community Education</h3>
                <p>Supporting educational initiatives in underserved communities.</p>
            </div>
            <div class="cause">
                <h3>Clean Water Initiative</h3>
                <p>Providing access to clean, safe drinking water.</p>
            </div>
            <div class="cause">
                <h3>Sustainable Agriculture</h3>
                <p>Promoting sustainable farming practices.</p>
            </div>
        </div>
    </section>

    <section class="section">
        <h2>How It Works</h2>
        <div class="how-it-works">
            <div class="step"><h3>1. Choose a Cause</h3><p>Select a cause that aligns with your values.</p></div>
            <div class="step"><h3>2. Make a Contribution</h3><p>Contribute through our secure platform.</p></div>
            <div class="step"><h3>3. Track Progress</h3><p>See the impact of your contribution.</p></div>
        </div>
    </section>

    <section id="get-involved" class="section">
        <h2>Get Involved</h2>
        <p>Volunteer opportunities will be available soon. Check back later or contact us for more information.</p>
    </section>

    <section class="section closing-cta">
        <h2>Ready to Make a Difference?</h2>
        <p>Your support helps us continue our important work.</p>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
