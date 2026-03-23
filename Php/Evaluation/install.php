<?php
/**
 * Kago HC - KPI System Installation
 * Run this file once to add Evaluation tables to the build12 database (humancapital2).
 * Uses the same database as build12/employer – see config/database.php.
 */

require_once __DIR__ . '/config/database.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Use existing humancapital2 database (do not create a new database)
$conn->select_db(DB_NAME);

// Create tables
$tables = "
-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    role ENUM('admin', 'manager', 'hr', 'developer', 'it', 'finance', 'marketing', 'employee') DEFAULT 'employee',
    department_id INT,
    position VARCHAR(100),
    hire_date DATE,
    profile_image VARCHAR(255),
    phone VARCHAR(20),
    status ENUM('active', 'inactive', 'on_leave') DEFAULT 'active',
    manager_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Departments table (Evaluation; kpi_departments to avoid conflict with employer's departments)
CREATE TABLE IF NOT EXISTS kpi_departments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT,
    head_id INT,
    parent_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- KPI Templates table
CREATE TABLE IF NOT EXISTS kpi_templates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    role_type ENUM('all', 'admin', 'manager', 'hr', 'developer', 'it', 'finance', 'marketing', 'employee') DEFAULT 'all',
    department_id INT,
    review_period ENUM('monthly', 'quarterly', 'semi-annual', 'annual') DEFAULT 'quarterly',
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- KPI Categories table
CREATE TABLE IF NOT EXISTS kpi_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    template_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    weight DECIMAL(5,2) DEFAULT 0,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (template_id) REFERENCES kpi_templates(id) ON DELETE CASCADE
);

-- KPI Metrics table
CREATE TABLE IF NOT EXISTS kpi_metrics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    template_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    measurement_type ENUM('numeric', 'percentage', 'rating', 'yes_no', 'text') DEFAULT 'rating',
    target_value DECIMAL(10,2),
    min_value DECIMAL(10,2) DEFAULT 0,
    max_value DECIMAL(10,2) DEFAULT 100,
    weight DECIMAL(5,2) DEFAULT 0,
    is_required BOOLEAN DEFAULT TRUE,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (category_id) REFERENCES kpi_categories(id) ON DELETE CASCADE,
    FOREIGN KEY (template_id) REFERENCES kpi_templates(id) ON DELETE CASCADE
);

-- Review Cycles table
CREATE TABLE IF NOT EXISTS review_cycles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    self_review_deadline DATE,
    manager_review_deadline DATE,
    calibration_deadline DATE,
    status ENUM('draft', 'active', 'in_review', 'calibration', 'completed', 'archived') DEFAULT 'draft',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Employee Goals table
CREATE TABLE IF NOT EXISTS employee_goals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    cycle_id INT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category ENUM('performance', 'development', 'project', 'behavioral', 'strategic') DEFAULT 'performance',
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    target_value DECIMAL(10,2),
    current_value DECIMAL(10,2) DEFAULT 0,
    unit VARCHAR(50),
    start_date DATE,
    due_date DATE,
    status ENUM('draft', 'pending_approval', 'approved', 'in_progress', 'completed', 'cancelled') DEFAULT 'draft',
    progress_percentage DECIMAL(5,2) DEFAULT 0,
    weight DECIMAL(5,2) DEFAULT 0,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Goal Milestones table
CREATE TABLE IF NOT EXISTS goal_milestones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    goal_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    due_date DATE,
    status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (goal_id) REFERENCES employee_goals(id) ON DELETE CASCADE
);

-- Goal Updates/Check-ins table
CREATE TABLE IF NOT EXISTS goal_updates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    goal_id INT NOT NULL,
    user_id INT NOT NULL,
    update_type ENUM('progress', 'blocker', 'achievement', 'note') DEFAULT 'progress',
    content TEXT NOT NULL,
    progress_value DECIMAL(10,2),
    attachments JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (goal_id) REFERENCES employee_goals(id) ON DELETE CASCADE
);

-- Performance Reviews table
CREATE TABLE IF NOT EXISTS performance_reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    reviewer_id INT NOT NULL,
    cycle_id INT NOT NULL,
    template_id INT NOT NULL,
    review_type ENUM('self', 'manager', 'peer', '360', 'calibrated') DEFAULT 'manager',
    status ENUM('not_started', 'in_progress', 'submitted', 'acknowledged', 'disputed', 'finalized') DEFAULT 'not_started',
    overall_rating DECIMAL(3,2),
    overall_score DECIMAL(5,2),
    strengths TEXT,
    improvements TEXT,
    manager_comments TEXT,
    employee_comments TEXT,
    development_plan TEXT,
    submitted_at TIMESTAMP NULL,
    acknowledged_at TIMESTAMP NULL,
    finalized_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES users(id),
    FOREIGN KEY (reviewer_id) REFERENCES users(id),
    FOREIGN KEY (template_id) REFERENCES kpi_templates(id)
);

-- Review Scores table
CREATE TABLE IF NOT EXISTS review_scores (
    id INT PRIMARY KEY AUTO_INCREMENT,
    review_id INT NOT NULL,
    metric_id INT NOT NULL,
    category_id INT NOT NULL,
    score DECIMAL(5,2),
    rating INT,
    actual_value DECIMAL(10,2),
    comments TEXT,
    evidence TEXT,
    FOREIGN KEY (review_id) REFERENCES performance_reviews(id) ON DELETE CASCADE,
    FOREIGN KEY (metric_id) REFERENCES kpi_metrics(id)
);

-- Competencies table
CREATE TABLE IF NOT EXISTS competencies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category ENUM('core', 'leadership', 'technical', 'behavioral') DEFAULT 'core',
    level_1_description TEXT,
    level_2_description TEXT,
    level_3_description TEXT,
    level_4_description TEXT,
    level_5_description TEXT,
    is_active BOOLEAN DEFAULT TRUE
);

-- Employee Competencies table
CREATE TABLE IF NOT EXISTS employee_competencies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    competency_id INT NOT NULL,
    current_level INT DEFAULT 1,
    target_level INT DEFAULT 3,
    assessed_by INT,
    assessed_at TIMESTAMP NULL,
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (competency_id) REFERENCES competencies(id)
);

-- Development Plans table
CREATE TABLE IF NOT EXISTS development_plans (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    cycle_id INT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    development_area VARCHAR(100),
    action_items TEXT,
    resources_needed TEXT,
    success_criteria TEXT,
    start_date DATE,
    target_date DATE,
    status ENUM('planned', 'in_progress', 'completed', 'on_hold') DEFAULT 'planned',
    progress_percentage DECIMAL(5,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Feedback table
CREATE TABLE IF NOT EXISTS feedback (
    id INT PRIMARY KEY AUTO_INCREMENT,
    from_user_id INT NOT NULL,
    to_user_id INT NOT NULL,
    feedback_type ENUM('praise', 'constructive', 'suggestion', 'recognition') DEFAULT 'praise',
    category VARCHAR(50),
    content TEXT NOT NULL,
    is_anonymous BOOLEAN DEFAULT FALSE,
    is_public BOOLEAN DEFAULT FALSE,
    visibility ENUM('private', 'manager', 'team', 'public') DEFAULT 'private',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_user_id) REFERENCES users(id),
    FOREIGN KEY (to_user_id) REFERENCES users(id)
);

-- Badges/Recognition table
CREATE TABLE IF NOT EXISTS badges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(255),
    category VARCHAR(50),
    points INT DEFAULT 0,
    criteria TEXT,
    is_active BOOLEAN DEFAULT TRUE
);

-- Employee Badges table
CREATE TABLE IF NOT EXISTS employee_badges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    badge_id INT NOT NULL,
    awarded_by INT,
    reason TEXT,
    awarded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (badge_id) REFERENCES badges(id)
);

-- OKRs (Objectives and Key Results) table
CREATE TABLE IF NOT EXISTS okrs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    team_id INT,
    department_id INT,
    parent_okr_id INT,
    level ENUM('company', 'department', 'team', 'individual') DEFAULT 'individual',
    objective VARCHAR(300) NOT NULL,
    description TEXT,
    quarter VARCHAR(10),
    year INT,
    status ENUM('draft', 'active', 'completed', 'cancelled') DEFAULT 'draft',
    progress_percentage DECIMAL(5,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Key Results table
CREATE TABLE IF NOT EXISTS key_results (
    id INT PRIMARY KEY AUTO_INCREMENT,
    okr_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    metric_type ENUM('number', 'percentage', 'currency', 'boolean') DEFAULT 'percentage',
    start_value DECIMAL(15,2) DEFAULT 0,
    current_value DECIMAL(15,2) DEFAULT 0,
    target_value DECIMAL(15,2) NOT NULL,
    unit VARCHAR(50),
    weight DECIMAL(5,2) DEFAULT 0,
    status ENUM('on_track', 'at_risk', 'behind', 'completed') DEFAULT 'on_track',
    FOREIGN KEY (okr_id) REFERENCES okrs(id) ON DELETE CASCADE
);

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT,
    link VARCHAR(255),
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Audit Log table
CREATE TABLE IF NOT EXISTS audit_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Settings table
CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    category VARCHAR(50),
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Rating Scales table
CREATE TABLE IF NOT EXISTS rating_scales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    min_value INT DEFAULT 1,
    max_value INT DEFAULT 5,
    is_default BOOLEAN DEFAULT FALSE
);

-- Rating Scale Values table
CREATE TABLE IF NOT EXISTS rating_scale_values (
    id INT PRIMARY KEY AUTO_INCREMENT,
    scale_id INT NOT NULL,
    value INT NOT NULL,
    label VARCHAR(50) NOT NULL,
    description TEXT,
    color VARCHAR(7),
    FOREIGN KEY (scale_id) REFERENCES rating_scales(id) ON DELETE CASCADE
);

-- Calibration Sessions table
CREATE TABLE IF NOT EXISTS calibration_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cycle_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    department_id INT,
    facilitator_id INT,
    scheduled_date DATETIME,
    status ENUM('scheduled', 'in_progress', 'completed') DEFAULT 'scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 9-Box Grid Placements table
CREATE TABLE IF NOT EXISTS nine_box_placements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    cycle_id INT NOT NULL,
    performance_rating ENUM('low', 'medium', 'high') NOT NULL,
    potential_rating ENUM('low', 'medium', 'high') NOT NULL,
    box_position INT,
    notes TEXT,
    assessed_by INT,
    assessed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
";

// Execute table creation
if ($conn->multi_query($tables)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->next_result());
}

// Insert default data
$defaultData = "
-- Insert default rating scale
INSERT INTO rating_scales (name, description, min_value, max_value, is_default) VALUES
('Standard 5-Point Scale', 'Default performance rating scale', 1, 5, TRUE);

INSERT INTO rating_scale_values (scale_id, value, label, description, color) VALUES
(1, 1, 'Needs Improvement', 'Performance consistently below expectations', '#EF4444'),
(1, 2, 'Developing', 'Performance sometimes meets expectations', '#F59E0B'),
(1, 3, 'Meets Expectations', 'Performance consistently meets expectations', '#3B82F6'),
(1, 4, 'Exceeds Expectations', 'Performance frequently exceeds expectations', '#10B981'),
(1, 5, 'Outstanding', 'Performance consistently exceeds expectations', '#8B5CF6');

-- Insert default departments
INSERT IGNORE INTO kpi_departments (name, code, description) VALUES
('Human Resources', 'HR', 'Human Resources and People Operations'),
('Information Technology', 'IT', 'Technology and Systems'),
('Engineering', 'ENG', 'Software Development and Engineering'),
('Finance', 'FIN', 'Finance and Accounting'),
('Marketing', 'MKT', 'Marketing and Communications'),
('Operations', 'OPS', 'Business Operations'),
('Sales', 'SALES', 'Sales and Business Development');

-- Insert default competencies
INSERT INTO competencies (name, description, category, level_1_description, level_2_description, level_3_description, level_4_description, level_5_description) VALUES
('Communication', 'Ability to convey information effectively', 'core', 'Basic verbal communication', 'Clear written and verbal communication', 'Adapts communication style to audience', 'Influences and persuades effectively', 'Expert communicator and presenter'),
('Problem Solving', 'Ability to analyze and resolve issues', 'core', 'Identifies basic problems', 'Analyzes problems systematically', 'Develops creative solutions', 'Solves complex organizational problems', 'Strategic problem solver'),
('Leadership', 'Ability to guide and inspire others', 'leadership', 'Leads self effectively', 'Leads small projects', 'Leads teams and initiatives', 'Leads departments or functions', 'Executive leadership capability'),
('Technical Skills', 'Job-specific technical competencies', 'technical', 'Basic technical knowledge', 'Working technical proficiency', 'Advanced technical skills', 'Expert level technical skills', 'Industry-leading expertise'),
('Collaboration', 'Ability to work effectively with others', 'behavioral', 'Works in team settings', 'Contributes actively to teams', 'Facilitates team collaboration', 'Builds cross-functional partnerships', 'Creates collaborative culture');

-- Insert default badges
INSERT INTO badges (name, description, icon, category, points) VALUES
('Top Performer', 'Achieved outstanding performance rating', '🏆', 'performance', 100),
('Goal Crusher', 'Completed all goals ahead of schedule', '🎯', 'achievement', 75),
('Team Player', 'Exceptional collaboration and teamwork', '🤝', 'collaboration', 50),
('Innovation Star', 'Implemented innovative solutions', '💡', 'innovation', 75),
('Mentor', 'Successfully mentored team members', '🌟', 'leadership', 60),
('Quick Learner', 'Rapidly acquired new skills', '📚', 'development', 40),
('Customer Champion', 'Exceptional customer service', '👑', 'service', 65),
('Reliability Rock', 'Consistent and dependable performance', '🪨', 'reliability', 45);

-- Insert default settings
INSERT INTO settings (setting_key, setting_value, setting_type, category, description) VALUES
('company_name', 'Kago HC', 'string', 'general', 'Company name'),
('review_period_default', 'quarterly', 'string', 'review', 'Default review period'),
('goal_approval_required', 'true', 'boolean', 'goals', 'Require manager approval for goals'),
('self_review_enabled', 'true', 'boolean', 'review', 'Enable self-assessment in reviews'),
('peer_review_enabled', 'true', 'boolean', 'review', 'Enable peer reviews'),
('360_review_enabled', 'true', 'boolean', 'review', 'Enable 360-degree reviews'),
('calibration_enabled', 'true', 'boolean', 'review', 'Enable calibration sessions'),
('okr_enabled', 'true', 'boolean', 'goals', 'Enable OKR framework'),
('notification_email', 'true', 'boolean', 'notifications', 'Send email notifications'),
('rating_scale_id', '1', 'number', 'review', 'Default rating scale ID');

-- Insert admin user
INSERT INTO users (employee_id, email, first_name, last_name, role, department_id, position) VALUES
('EMP001', 'admin@kagohc.com', 'System', 'Administrator', 'admin', 1, 'System Administrator');

-- Insert sample employees
INSERT INTO users (employee_id, email, first_name, last_name, role, department_id, position, manager_id) VALUES
('EMP002', 'hr.manager@kagohc.com', 'Sarah', 'Johnson', 'hr', 1, 'HR Manager', 1),
('EMP003', 'dev.lead@kagohc.com', 'Michael', 'Chen', 'developer', 3, 'Senior Developer', 1),
('EMP004', 'it.specialist@kagohc.com', 'Emily', 'Davis', 'it', 2, 'IT Specialist', 1),
('EMP005', 'finance.analyst@kagohc.com', 'David', 'Wilson', 'finance', 4, 'Financial Analyst', 1);

-- Insert sample KPI template for developers
INSERT INTO kpi_templates (name, description, role_type, department_id, review_period, created_by) VALUES
('Developer Performance Template', 'Standard KPI template for software developers', 'developer', 3, 'quarterly', 1),
('HR Performance Template', 'KPI template for HR professionals', 'hr', 1, 'quarterly', 1),
('General Employee Template', 'Standard template for all employees', 'all', NULL, 'quarterly', 1);

-- Insert KPI categories for developer template
INSERT INTO kpi_categories (template_id, name, description, weight, sort_order) VALUES
(1, 'Technical Excellence', 'Code quality, technical skills, and problem-solving', 30, 1),
(1, 'Productivity & Delivery', 'Task completion, deadlines, and output quality', 25, 2),
(1, 'Collaboration & Communication', 'Team work, knowledge sharing, and communication', 20, 3),
(1, 'Innovation & Learning', 'Continuous improvement and skill development', 15, 4),
(1, 'Professional Growth', 'Career development and goal achievement', 10, 5);

-- Insert KPI metrics for developer template
INSERT INTO kpi_metrics (category_id, template_id, name, description, measurement_type, target_value, weight) VALUES
(1, 1, 'Code Quality Score', 'Average code review score and bug rate', 'rating', 4, 10),
(1, 1, 'Technical Problem Solving', 'Ability to solve complex technical challenges', 'rating', 4, 10),
(1, 1, 'System Knowledge', 'Understanding of system architecture and codebase', 'rating', 4, 10),
(2, 1, 'Sprint Velocity', 'Story points completed per sprint', 'numeric', 30, 8),
(2, 1, 'On-Time Delivery', 'Percentage of tasks delivered on time', 'percentage', 90, 9),
(2, 1, 'Quality of Deliverables', 'Defect rate and rework needed', 'rating', 4, 8),
(3, 1, 'Team Collaboration', 'Effectiveness in team projects', 'rating', 4, 7),
(3, 1, 'Code Reviews', 'Quality and timeliness of code reviews', 'rating', 4, 7),
(3, 1, 'Documentation', 'Quality of technical documentation', 'rating', 4, 6),
(4, 1, 'Innovation Contributions', 'New ideas and improvements proposed', 'rating', 3, 8),
(4, 1, 'Skill Development', 'Learning new technologies and skills', 'rating', 4, 7),
(5, 1, 'Goal Achievement', 'Progress on personal development goals', 'percentage', 80, 5),
(5, 1, 'Mentorship', 'Contribution to team knowledge sharing', 'rating', 3, 5);

-- Insert a sample review cycle
INSERT INTO review_cycles (name, start_date, end_date, self_review_deadline, manager_review_deadline, status, created_by) VALUES
('Q1 2025 Performance Review', '2025-01-01', '2025-03-31', '2025-04-07', '2025-04-14', 'active', 1);
";

// Execute default data insertion
if ($conn->multi_query($defaultData)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->next_result());
}

echo "<h1>Kago HC KPI System - Installation Complete!</h1>";
echo "<p>Evaluation tables have been added to <strong>" . htmlspecialchars(DB_NAME) . "</strong> (build12 shared database).</p>";
echo "<p><strong>Default Admin Account:</strong></p>";
echo "<ul>";
echo "<li>Email: admin@kagohc.com</li>";
echo "</ul>";
echo "<p><a href='index.php'>Go to Dashboard</a></p>";
echo "<p><small>To run the same schema manually (e.g. via phpMyAdmin), use <code>config/evaluation_tables_humancapital2.sql</code>.</small></p>";

$conn->close();
?>