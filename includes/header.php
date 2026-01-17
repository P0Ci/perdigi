<?php
// Start output buffering so subsequent header() calls (redirects) work even if some output was generated
if (!ob_get_level()) ob_start();

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

$conn = getConnection();
$user = getCurrentUser();
$flash = getFlash();

// Cek pengingat pengembalian
if (isLoggedIn()) {
    cekPengingatPengembalian($conn);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? SITE_NAME ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Updated color scheme to Orange, Gray, White */
        :root {
            --primary: #F97316;
            --primary-dark: #EA580C;
            --primary-light: #FDBA74;
            --secondary: #FB923C;
            --success: #22C55E;
            --warning: #FBBF24;
            --danger: #EF4444;
            --dark: #1F2937;
            --light: #F9FAFB;
            --gray: #6B7280;
            --gray-light: #9CA3AF;
            --gray-dark: #374151;
            --white: #FFFFFF;
        }
        
        * {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        
        body {
            background-color: #F3F4F6;
            min-height: 100vh;
        }
        
        /* Sidebar - Dark gray with orange accents */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1F2937 0%, #111827 100%);
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
            transition: all 0.3s;
        }
        
        .sidebar-brand {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-brand h4 {
            color: white;
            margin: 0;
            font-weight: 700;
        }
        
        .sidebar-brand h4 i {
            color: var(--primary);
        }
        
        .sidebar-brand small {
            color: var(--gray-light);
            font-size: 0.75rem;
        }
        
        .sidebar-menu {
            padding: 1rem 0;
        }
        
        .sidebar-menu .menu-header {
            color: var(--gray-light);
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 1rem 1.5rem 0.5rem;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: #9CA3AF;
            text-decoration: none;
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }
        
        /* Active/hover state with orange */
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(249, 115, 22, 0.1);
            color: white;
            border-left-color: var(--primary);
        }
        
        .sidebar-menu a.active i {
            color: var(--primary);
        }
        
        .sidebar-menu a i {
            width: 20px;
            margin-right: 12px;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 0;
            min-height: 100vh;
        }
        
        /* Top Navbar */
        .top-navbar {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .search-box {
            position: relative;
            width: 300px;
        }
        
        .search-box input {
            width: 100%;
            padding: 0.5rem 1rem 0.5rem 2.5rem;
            border: 1px solid #E5E7EB;
            border-radius: 8px;
            background: var(--light);
            transition: all 0.2s;
        }
        
        /* Search focus with orange */
        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
        }
        
        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }
        
        .user-dropdown img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-light);
        }
        
        /* Content Area */
        .content-area {
            padding: 2rem;
        }
        
        /* Cards - Orange accent styling */
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border: 1px solid #F3F4F6;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(249, 115, 22, 0.15);
            border-color: var(--primary-light);
        }
        
        .stat-card .icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        
        .stat-card .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--dark);
        }
        
        .stat-card .stat-label {
            color: var(--gray);
            font-size: 0.875rem;
        }
        
        /* Orange primary icon box */
        .icon-box.bg-primary,
        .bg-primary.bg-opacity-10 {
            background: rgba(249, 115, 22, 0.1) !important;
        }
        
        .icon-box.text-primary,
        .text-primary {
            color: var(--primary) !important;
        }
        
        /* Book Cards */
        .book-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border: 1px solid #F3F4F6;
        }
        
        .book-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(249, 115, 22, 0.15);
        }
        
        /* Book cover gradient with orange */
        .book-card .book-cover {
            height: 200px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }
        
        .book-card .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .book-card .book-info {
            padding: 1rem;
        }
        
        .book-card .book-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.25rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .book-card .book-author {
            color: var(--gray);
            font-size: 0.875rem;
        }
        
        /* Badge */
        .badge-available {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }
        
        .badge-unavailable {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }
        
        /* Star Rating */
        .star-rating {
            display: inline-flex;
            flex-direction: row-reverse;
            gap: 2px;
        }
        
        .star-rating input {
            display: none;
        }
        
        .star-rating label {
            cursor: pointer;
            color: #D1D5DB;
            transition: color 0.2s;
        }
        
        /* Star rating with orange */
        .star-rating input:checked ~ label,
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: var(--primary);
        }
        
        .text-warning {
            color: var(--primary) !important;
        }
        
        /* Tables */
        .table-modern {
            background: white;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .table-modern th {
            background: var(--light);
            font-weight: 600;
            color: var(--dark);
            border: none;
            padding: 1rem;
        }
        
        .table-modern td {
            padding: 1rem;
            border-color: #E5E7EB;
            vertical-align: middle;
        }
        
        /* Buttons - Orange primary buttons */
        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            color: white;
        }
        
        .btn-primary:focus {
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.3);
        }
        
        .btn-outline-primary {
            border-color: var(--primary);
            color: var(--primary);
        }
        
        .btn-outline-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }
        
        /* Links */
        a {
            color: var(--primary);
        }
        
        a:hover {
            color: var(--primary-dark);
        }
        
        /* Notification Badge */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger);
            color: white;
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 10px;
        }
        
        /* Cards */
        .card {
            border: 1px solid #E5E7EB;
            border-radius: 16px;
        }
        
        .card-header {
            border-bottom: 1px solid #E5E7EB;
        }
        
        /* Form Controls - Orange focus state */
        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
        }
        
        .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        /* Pagination */
        .page-link {
            color: var(--primary);
        }
        
        .page-item.active .page-link {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        /* Progress bar */
        .progress-bar {
            background-color: var(--primary);
        }
        
        /* Alerts */
        .alert-primary {
            background-color: rgba(249, 115, 22, 0.1);
            border-color: rgba(249, 115, 22, 0.2);
            color: var(--primary-dark);
        }
        
        /* Badge Primary */
        .badge.bg-primary {
            background-color: var(--primary) !important;
        }
        
        /* Dropdown */
        .dropdown-item.active,
        .dropdown-item:active {
            background-color: var(--primary);
        }
        
        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #F3F4F6;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #D1D5DB;
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--gray);
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
