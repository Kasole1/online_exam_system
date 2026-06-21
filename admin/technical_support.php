<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Technical Support - TPSC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Times New Roman', Times, serif; }
        body { background: #f0ece6; }
        
        .sidebar {
            min-height: 100vh;
            background: #1a2a3a;
            box-shadow: 4px 0 20px rgba(0,0,0,0.08);
        }
        .sidebar .brand { padding: 25px 20px; border-bottom: 1px solid rgba(255,255,255,0.06); }
        .sidebar .brand h5 { color: #e8d5b5; font-weight: 700; font-family: 'Inter', sans-serif; }
        .sidebar .brand small { color: rgba(232,213,181,0.5); font-size: 10px; letter-spacing: 1.5px; text-transform: uppercase; font-family: 'Inter', sans-serif; }
        .sidebar .nav-link {
            color: rgba(232,213,181,0.6);
            padding: 12px 20px;
            margin: 4px 12px;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
        }
        .sidebar .nav-link:hover { background: rgba(232,213,181,0.08); color: #e8d5b5; transform: translateX(4px); }
        .sidebar .nav-link.active { background: linear-gradient(135deg, #5b7c9e, #8aa9c9); color: #fff; box-shadow: 0 4px 15px rgba(91,124,158,0.3); }
        .sidebar .nav-link i { width: 24px; text-align: center; }
        .sidebar .footer-text { color: rgba(232,213,181,0.2); font-size: 10px; letter-spacing: 1px; font-family: 'Inter', sans-serif; }
        
        .main-content { padding: 30px; }
        .page-title { font-family: 'Inter', sans-serif; font-weight: 800; color: #1a2a3a; font-size: 28px; letter-spacing: -1px; }
        .page-title span { color: #8aa9c9; }
        .page-subtitle { color: #a8b5c0; font-weight: 400; font-size: 15px; font-family: 'Inter', sans-serif; }
        
        .card-modern {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(44,62,80,0.05);
            background: #ffffff;
            border: 1px solid rgba(232,213,181,0.15);
            padding: 20px 24px;
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, #5b7c9e, #8aa9c9);
            border: none;
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 600;
            color: #fff;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }
        .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(91,124,158,0.3); color: #fff; }
        
        .ticket-card {
            border-left: 4px solid #8aa9c9;
            transition: all 0.3s ease;
        }
        .ticket-card:hover { border-color: #d4af37; transform: translateX(4px); }
        .status-open { background: #eafaf1; color: #2d8f5c; }
        .status-closed { background: #f8f5f0; color: #a8b5c0; }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-in { animation: fadeInUp 0.5s ease forwards; opacity: 0; }
        .delay-1 { animation-delay: 0.05s; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 p-0 sidebar">
                <div class="brand text-center">
                    <h5><i class="fas fa-graduation-cap me-2"></i>TPSC</h5>
                    <small>Admin Panel</small>
                </div>
                <div class="py-3">
                    <a href="dashboard.php" class="nav-link"><i class="fas fa-th-large me-3"></i>Dashboard</a>
                    <a href="manage_users.php" class="nav-link"><i class="fas fa-users me-3"></i>Manage Users</a>
                    <a href="manage_exams.php" class="nav-link"><i class="fas fa-file-alt me-3"></i>Manage Exams</a>
                    <a href="technical_support.php" class="nav-link active"><i class="fas fa-headset me-3"></i>Technical Support</a>
                    <a href="reports.php" class="nav-link"><i class="fas fa-chart-bar me-3"></i>Reports</a>
                    <hr class="mx-3 my-3" style="border-color: rgba(232,213,181,0.08);">
                    <a href="../auth/logout.php" class="nav-link"><i class="fas fa-sign-out-alt me-3"></i>Logout</a>
                </div>
                <div class="text-center footer-text py-3">ICT - TPSC Tanga</div>
            </div>
            
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4 animate-in">
                    <div>
                        <h2 class="page-title">🛠️ <span>Technical Support</span></h2>
                        <p class="page-subtitle">Manage support tickets and system issues</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark px-4 py-2 rounded-pill border">
                            <i class="fas fa-headset me-2" style="color:#8aa9c9;"></i>
                            Support Center
                        </span>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="row g-4 mb-4 animate-in delay-1">
                    <div class="col-md-3">
                        <div class="card text-center p-3 h-100">
                            <h3 class="text-primary">0</h3>
                            <p class="text-muted">Open Tickets</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center p-3 h-100">
                            <h3 class="text-success">0</h3>
                            <p class="text-muted">Resolved</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center p-3 h-100">
                            <h3 class="text-warning">0</h3>
                            <p class="text-muted">In Progress</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center p-3 h-100">
                            <h3 class="text-danger">0</h3>
                            <p class="text-muted">Critical</p>
                        </div>
                    </div>
                </div>
                
                <div class="card-modern animate-in delay-2">
                    <h5 class="mb-3" style="font-family:'Inter',sans-serif;font-weight:700;color:#1a2a3a;">
                        <i class="fas fa-ticket-alt me-2" style="color:#8aa9c9;"></i>
                        Support Tickets
                    </h5>
                    
                    <div class="empty-state text-center py-5">
                        <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                        <h5>No Support Tickets</h5>
                        <p class="text-muted">Tickets will appear here when users submit support requests.</p>
                    </div>
                    
                    <div class="mt-3">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Support Channels:</strong><br>
                            📧 Email: support@tpsc.ac.tz<br>
                            📞 Phone: +255 123 456 789<br>
                            💬 Live Chat: Available 8:00 AM - 5:00 PM
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
