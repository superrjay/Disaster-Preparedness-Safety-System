<?php
include_once 'includes/config.php';

// Fetch upcoming drills for public viewing
$drills_sql = "SELECT * FROM drill_schedules WHERE schedule_date >= CURDATE() AND status = 'scheduled' ORDER BY schedule_date ASC LIMIT 3";
$drills_stmt = $pdo->prepare($drills_sql);
$drills_stmt->execute();
$drills = $drills_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch evacuation maps for public viewing
$maps_sql = "SELECT * FROM evacuation_maps ORDER BY created_at DESC LIMIT 6";
$maps_stmt = $pdo->prepare($maps_sql);
$maps_stmt->execute();
$maps = $maps_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch activities/events for public viewing
$activities_sql = "SELECT * FROM activities_events WHERE status = 'upcoming' ORDER BY event_date ASC LIMIT 5";
$activities_stmt = $pdo->prepare($activities_sql);
$activities_stmt->execute();
$activities = $activities_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch emergency contacts for public viewing
$contacts_sql = "SELECT * FROM emergency_contacts LIMIT 8";
$contacts_stmt = $pdo->prepare($contacts_sql);
$contacts_stmt->execute();
$contacts = $contacts_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OSAS - Office of Safety and Security</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    
    <!-- AOS CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <!-- CUSTOM CSS -->
    <link href="css/osas_style.css" rel="stylesheet">
    
    <style>
        /* Additional styles for centered sections */
        .centered-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 4rem 0;
        }
        
        .centered-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: #212529;
        }
        
        .section-subtitle {
            font-size: 1.1rem;
            color: #6c757d;
            max-width: 700px;
            margin: 0 auto;
        }
        
        .contact-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
            text-align: center;
        }
        
        .contact-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top glass-effect">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-shield-alt me-2"></i>OSAS
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#drills">Safety Drills</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#maps">Evacuation Maps</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contacts">Emergency Contacts</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="floating-shape shape-1"></div>
        <div class="floating-shape shape-2"></div>
        <div class="floating-shape shape-3"></div>
        
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content text-white" data-aos="fade-right">
                    <h1 class="display-4 fw-bold mb-4">Safety First, Always</h1>
                    <p class="lead mb-4">The Office of Safety and Security is committed to ensuring a safe and secure environment for our students, staff, and visitors through comprehensive safety protocols and emergency preparedness.</p>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="#drills" class="btn btn-light btn-lg px-4 py-2 rounded-pill fw-semibold">
                            <i class="fas fa-calendar-alt me-2"></i>View Safety Drills
                        </a>
                        <a href="#maps" class="btn btn-outline-light btn-lg px-4 py-2 rounded-pill fw-semibold">
                            <i class="fas fa-map me-2"></i>Evacuation Maps
                        </a>
                    </div>
                </div>
                <div class="col-lg-6" data-aos="fade-left" data-aos-delay="200">
                    <div class="text-center">
                        <div class="login-card p-5 mx-auto" style="max-width: 400px;">
                            <h3 class="fw-bold mb-4 text-center">Access Your Account</h3>
                            <form action="login.php" method="POST">
                                <div class="mb-3">
                                    <input type="text" class="form-control" placeholder="Username" name="username" required>
                                </div>
                                <div class="mb-3">
                                    <input type="password" class="form-control" placeholder="Password" name="password" required>
                                </div>
                                <button type="submit" class="btn-gradient w-100 py-2">Sign In</button>
                            </form>
                            <div class="text-center mt-3">
                                <small class="text-muted">Don't have an account? <a href="register.php" class="text-decoration-none">Register here</a></small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="centered-section">
        <div class="container">
            <div class="centered-container">
                <div class="section-header" data-aos="fade-up">
                    <h2 class="section-title">Safety Statistics</h2>
                    <p class="section-subtitle">Our commitment to safety is reflected in these numbers</p>
                </div>
                <div class="row text-center justify-content-center">
                    <div class="col-md-3 col-6 mb-4" data-aos="fade-up">
                        <div class="stats-counter"><?php echo count($drills); ?></div>
                        <p class="text-muted">Upcoming Drills</p>
                    </div>
                    <div class="col-md-3 col-6 mb-4" data-aos="fade-up" data-aos-delay="100">
                        <div class="stats-counter"><?php echo count($maps); ?></div>
                        <p class="text-muted">Evacuation Maps</p>
                    </div>
                    <div class="col-md-3 col-6 mb-4" data-aos="fade-up" data-aos-delay="300">
                        <div class="stats-counter"><?php echo count($contacts); ?></div>
                        <p class="text-muted">Emergency Contacts</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Safety Drills Section -->
    <section id="drills" class="py-5">
        <div class="container">
            <h2 class="section-title text-center" data-aos="fade-up">Upcoming Safety Drills</h2>
            <div class="row g-4">
                <?php if (count($drills) > 0): ?>
                    <?php foreach ($drills as $index => $drill): ?>
                        <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                            <div class="drill-card">
                                <div class="card-body p-4">
                                    <span class="drill-badge badge bg-success">Scheduled</span>
                                    <h5 class="card-title fw-bold"><?php echo htmlspecialchars($drill['title']); ?></h5>
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo date('F j, Y', strtotime($drill['schedule_date'])); ?>
                                        </small>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo date('g:i A', strtotime($drill['schedule_time'])); ?>
                                        </small>
                                    </div>
                                    <p class="card-text text-muted"><?php echo htmlspecialchars($drill['description']); ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($drill['type']); ?></span>
                                        <small class="text-muted"><?php echo htmlspecialchars($drill['location']); ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center" data-aos="fade-up">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>No upcoming safety drills scheduled at the moment.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Evacuation Maps Section -->
    <section id="maps" class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center" data-aos="fade-up">Evacuation Maps & Plans</h2>
            <p class="section-description text-center mb-5" data-aos="fade-up" data-aos-delay="100">
                Emergency evacuation routes and safety plans for campus buildings
            </p>
            
            <div class="row g-4">
                <?php if (count($maps) > 0): ?>
                    <?php foreach ($maps as $index => $map): ?>
                        <div class="col-xl-4 col-lg-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                            <div class="map-card">
                                <div class="card-body p-4">
                                    <div class="map-header mb-3">
                                        <h5 class="fw-bold text-dark mb-2"><?php echo htmlspecialchars($map['title']); ?></h5>
                                        <span class="badge bg-danger px-3 py-2">
                                            <i class="fas fa-map-marker-alt me-1"></i>
                                            <?php echo htmlspecialchars($map['location']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="map-description mb-4">
                                        <p class="text-muted mb-0"><?php echo htmlspecialchars($map['description']); ?></p>
                                    </div>
                                    
                                    <div class="map-preview mb-4">
                                        <?php if ($map['file_path']): ?>
                                            <?php 
                                            $file_extension = pathinfo($map['file_path'], PATHINFO_EXTENSION);
                                            if (in_array(strtolower($file_extension), ['jpg', 'jpeg', 'png', 'gif'])): 
                                            ?>
                                                <div class="map-image position-relative rounded-3 overflow-hidden">
                                                    <img src="<?php echo $map['file_path']; ?>" 
                                                         class="w-100"
                                                         alt="<?php echo htmlspecialchars($map['title']); ?>"
                                                         style="height: 200px; object-fit: cover;"
                                                         onclick="openImageModal('<?php echo $map['file_path']; ?>', '<?php echo htmlspecialchars($map['title']); ?>')">
                                                    <div class="image-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center">
                                                        <span class="view-text text-white fw-bold fs-5">
                                                            <i class="fas fa-search-plus me-2"></i>View Map
                                                        </span>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="file-download text-center py-4 border-2 border-dashed border-secondary rounded-3">
                                                    <a href="<?php echo $map['file_path']; ?>" download class="download-btn btn btn-primary px-4 py-2 rounded-pill">
                                                        <i class="fas fa-download me-2"></i>
                                                        Download Map File
                                                    </a>
                                                    <small class="text-muted d-block mt-2">Format: <?php echo strtoupper($file_extension); ?></small>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="no-file text-center py-5 border-2 border-dashed border-light rounded-3">
                                                <i class="fas fa-file-excel text-muted fs-1 mb-3"></i>
                                                <p class="text-muted mb-0">No file available</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="map-footer d-flex justify-content-between align-items-center pt-3 border-top">
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i>
                                            Updated: <?php echo date('M j, Y', strtotime($map['created_at'])); ?>
                                        </small>
                                        <?php if ($map['file_path'] && in_array(strtolower(pathinfo($map['file_path'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    onclick="openImageModal('<?php echo $map['file_path']; ?>', '<?php echo htmlspecialchars($map['title']); ?>')">
                                                <i class="fas fa-expand me-1"></i>Full View
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center" data-aos="fade-up">
                        <div class="alert alert-info py-5">
                            <i class="fas fa-info-circle me-2 fs-4"></i>
                            <h5 class="d-inline">No evacuation maps available at the moment.</h5>
                            <p class="mb-0 mt-2">Please check back later for updated evacuation plans.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if (count($maps) > 0): ?>
                <div class="text-center mt-5" data-aos="fade-up">
                    <a href="maps.php" class="btn btn-outline-primary btn-lg px-4">
                        <i class="fas fa-map me-2"></i>View All Maps
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Image Modal for larger view -->
    <div id="imageModal" class="modal fade" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 bg-transparent">
                <div class="modal-header border-0 pb-0">
                    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImage" src="" alt="" class="img-fluid rounded-3 shadow-lg">
                    <div class="image-caption mt-3">
                        <h4 class="text-white mb-0" id="modalTitle"></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Centered Emergency Contacts Section -->
    <section id="contacts" class="centered-section">
        <div class="container">
            <div class="centered-container">
                <div class="section-header" data-aos="fade-up">
                    <h2 class="section-title">Emergency Contacts</h2>
                    <p class="section-subtitle">Important contacts for emergency situations</p>
                </div>
                <div class="row g-4 justify-content-center">
                    <?php if (count($contacts) > 0): ?>
                        <?php foreach ($contacts as $index => $contact): ?>
                            <div class="col-lg-3 col-md-4 col-sm-6" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                                <div class="contact-card">
                                    <h6 class="fw-bold mb-2"><?php echo htmlspecialchars($contact['name']); ?></h6>
                                    <small class="text-muted d-block mb-2"><?php echo htmlspecialchars($contact['relationship']); ?></small>
                                    <?php if ($contact['phone']): ?>
                                        <small class="text-primary d-block mb-1">
                                            <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($contact['phone']); ?>
                                        </small>
                                    <?php endif; ?>
                                    <?php if ($contact['email']): ?>
                                        <small class="text-muted d-block">
                                            <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($contact['email']); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center" data-aos="fade-up">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>No emergency contacts available.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5 class="fw-bold mb-3">
                        <i class="fas fa-shield-alt me-2"></i>OSAS
                    </h5>
                    <p class="text-light">Ensuring a safe and secure environment for our educational community through comprehensive safety protocols and emergency preparedness.</p>
                </div>
                <div class="col-lg-2 col-6 mb-4">
                    <h6 class="fw-bold mb-3">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="#home" class="text-light text-decoration-none">Home</a></li>
                        <li><a href="#drills" class="text-light text-decoration-none">Safety Drills</a></li>
                        <li><a href="#maps" class="text-light text-decoration-none">Maps</a></li>
                        <li><a href="#contacts" class="text-light text-decoration-none">Contacts</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-6 mb-4">
                    <h6 class="fw-bold mb-3">Account</h6>
                    <ul class="list-unstyled">
                        <li><a href="login.php" class="text-light text-decoration-none">Login</a></li>
                        <li><a href="register.php" class="text-light text-decoration-none">Register</a></li>
                        <li><a href="#" class="text-light text-decoration-none">Forgot Password</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 mb-4">
                    <h6 class="fw-bold mb-3">Contact Info</h6>
                    <ul class="list-unstyled text-light">
                        <li class="mb-2">
                            <i class="fas fa-phone me-2"></i>+1 (555) 123-4567
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-envelope me-2"></i>safety@school.edu
                        </li>
                        <li>
                            <i class="fas fa-map-marker-alt me-2"></i>123 Safety St, Education City
                        </li>
                    </ul>
                </div>
            </div>
            <hr class="bg-light">
            <div class="text-center py-3">
                <small class="text-light">&copy; 2025 Office of Safety and Security. All rights reserved.</small>
            </div>
        </div>
    </footer>

    <!-- Back to Top -->
    <a href="#" class="back-to-top">
        <i class="fas fa-chevron-up"></i>
    </a>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100
        });

        // Image Modal Functions with Bootstrap
        function openImageModal(imageSrc, title) {
            const modalImage = document.getElementById('modalImage');
            const modalTitle = document.getElementById('modalTitle');
            
            modalImage.src = imageSrc;
            modalTitle.textContent = title;
            
            // Show Bootstrap modal
            const modal = new bootstrap.Modal(document.getElementById('imageModal'));
            modal.show();
        }

        // Back to top button
        document.addEventListener('DOMContentLoaded', function() {
            const backToTop = document.querySelector('.back-to-top');
            
            window.addEventListener('scroll', function() {
                if (window.pageYOffset > 300) {
                    backToTop.style.display = 'flex';
                } else {
                    backToTop.style.display = 'none';
                }
            });

            backToTop.addEventListener('click', function(e) {
                e.preventDefault();
                window.scrollTo({top: 0, behavior: 'smooth'});
            });

            // Smooth scrolling for navigation links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>