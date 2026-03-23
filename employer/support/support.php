<?php
// Function to format HTML email with newsletter-style design
function formatEmailHTML($data, $type = 'support', $ticketId = null) {
    if (!$ticketId) {
        $ticketId = "TNG-" . date('Ymd') . "-" . rand(1000, 9999);
    }
    
    $urgencyClass = strtolower($data['urgency']);
    $urgencyColor = $urgencyClass == 'high' ? '#ef4444' : ($urgencyClass == 'medium' ? '#f97316' : '#0ea5e9');
    $urgencyBg = $urgencyClass == 'high' ? '#fef2f2' : ($urgencyClass == 'medium' ? '#ffedd5' : '#f0f9ff');
    
    if ($type === 'support') {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>New Support Ticket #$ticketId - Kago HC CRM</title>
            <style>
                body { 
                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; 
                    line-height: 1.6; 
                    color: #333333; 
                    margin: 0;
                    padding: 0;
                    background-color: #f8fafc;
                }
                .email-container { 
                    max-width: 700px; 
                    margin: 0 auto; 
                    background: white;
                    border-radius: 16px;
                    overflow: hidden;
                    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
                }
                .header { 
                    background: linear-gradient(135deg, #000000 0%, #1a1a1a 100%);
                    color: white; 
                    padding: 50px 40px;
                    text-align: center;
                }
                .logo {
                    width: 140px;
                    height: auto;
                    margin: 0 auto 25px;
                    display: block;
                }
                .header h1 {
                    margin: 0;
                    font-size: 32px;
                    font-weight: 800;
                    letter-spacing: -0.5px;
                    color: #ffffff;
                }
                .header p {
                    margin: 15px 0 0;
                    opacity: 0.9;
                    font-size: 18px;
                    color: #cccccc;
                }
                .ticket-id { 
                    font-size: 28px; 
                    font-weight: bold; 
                    background: rgba(255,255,255,0.15); 
                    padding: 12px 32px; 
                    border-radius: 40px; 
                    display: inline-block; 
                    margin-top: 25px;
                    color: #ffffff;
                    letter-spacing: 1px;
                }
                .content { 
                    padding: 50px 40px; 
                }
                .section { 
                    margin-bottom: 40px; 
                    padding-bottom: 40px; 
                    border-bottom: 2px solid #f1f5f9; 
                }
                .section:last-child { 
                    border-bottom: none; 
                    margin-bottom: 0;
                }
                h2 { 
                    color: #000000; 
                    margin-top: 0; 
                    margin-bottom: 30px; 
                    font-size: 28px;
                    font-weight: 800;
                    position: relative;
                    padding-bottom: 15px;
                }
                h2:after {
                    content: '';
                    position: absolute;
                    left: 0;
                    bottom: 0;
                    width: 60px;
                    height: 4px;
                    background: linear-gradient(135deg, #000000 0%, #333333 100%);
                    border-radius: 2px;
                }
                h3 { 
                    color: #333333; 
                    margin-bottom: 20px; 
                    font-size: 22px;
                    font-weight: 700;
                    margin-top: 35px;
                }
                .info-grid { 
                    display: grid; 
                    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
                    gap: 20px; 
                    margin-top: 25px;
                }
                .info-item { 
                    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
                    padding: 25px; 
                    border-radius: 12px; 
                    border-left: 4px solid #000000;
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
                    transition: transform 0.3s ease, box-shadow 0.3s ease;
                }
                .info-item:hover {
                    transform: translateY(-5px);
                    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
                }
                .label { 
                    font-weight: 600; 
                    color: #64748b; 
                    font-size: 14px; 
                    display: block; 
                    margin-bottom: 10px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                .value { 
                    color: #1e293b; 
                    font-size: 18px;
                    font-weight: 600;
                    line-height: 1.5;
                }
                .urgency-badge { 
                    display: inline-block; 
                    padding: 8px 20px; 
                    border-radius: 30px; 
                    font-size: 14px; 
                    font-weight: 700; 
                    background: $urgencyBg; 
                    color: $urgencyColor;
                    border: 2px solid rgba(0,0,0,0.1);
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
                }
                .description-box { 
                    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); 
                    padding: 30px; 
                    border-radius: 12px; 
                    border: 2px solid #e2e8f0;
                    margin: 25px 0;
                    white-space: pre-wrap;
                    line-height: 1.8;
                    font-size: 16px;
                    color: #475569;
                }
                .steps-box { 
                    background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); 
                    padding: 35px; 
                    border-radius: 12px; 
                    border-left: 6px solid #000000;
                    margin-top: 40px;
                    position: relative;
                    overflow: hidden;
                }
                .steps-box:before {
                    content: '';
                    position: absolute;
                    top: 0;
                    right: 0;
                    width: 100px;
                    height: 100px;
                    background: rgba(0, 0, 0, 0.03);
                    border-radius: 0 0 0 100%;
                }
                .steps-box h3 { 
                    color: #000000;
                    margin-top: 0;
                    position: relative;
                    z-index: 1;
                }
                .steps-box ol { 
                    margin: 25px 0 0 0; 
                    padding-left: 25px;
                    position: relative;
                    z-index: 1;
                }
                .steps-box li { 
                    margin-bottom: 15px;
                    color: #334155;
                    font-size: 16px;
                    line-height: 1.6;
                    padding-left: 10px;
                }
                .steps-box li strong {
                    color: #000000;
                }
                .footer { 
                    background: #000000; 
                    padding: 50px 40px; 
                    text-align: center; 
                    color: #ffffff; 
                    font-size: 14px; 
                    border-top: 2px solid #333333;
                    position: relative;
                    overflow: hidden;
                }
                .footer:before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: 0;
                    right: 0;
                    height: 1px;
                    background: linear-gradient(90deg, transparent, #ffffff, transparent);
                }
                .footer a { 
                    color: #ffffff; 
                    text-decoration: none;
                    font-weight: 600;
                    transition: color 0.3s ease;
                }
                .footer a:hover { 
                    color: #cccccc; 
                    text-decoration: underline;
                }
                .contact-info { 
                    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); 
                    padding: 35px; 
                    border-radius: 12px; 
                    border-left: 6px solid #000000;
                    margin: 40px 0;
                    position: relative;
                    overflow: hidden;
                }
                .contact-info:before {
                    content: '';
                    position: absolute;
                    top: -50px;
                    right: -50px;
                    width: 150px;
                    height: 150px;
                    background: rgba(255, 255, 255, 0.1);
                    border-radius: 50%;
                }
                .contact-info h3 { 
                    color: #000000; 
                    margin-top: 0;
                    position: relative;
                    z-index: 1;
                }
                .contact-info ul { 
                    margin: 20px 0 0 0; 
                    padding-left: 25px;
                    position: relative;
                    z-index: 1;
                }
                .contact-info li { 
                    margin-bottom: 12px;
                    font-size: 16px;
                    color: #374151;
                    line-height: 1.6;
                }
                .contact-info strong {
                    color: #000000;
                }
                .icon-item {
                    display: flex;
                    align-items: center;
                    gap: 15px;
                    margin-bottom: 15px;
                }
                .icon {
                    font-size: 24px;
                    min-width: 40px;
                    text-align: center;
                }
                .message-box {
                    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
                    border-radius: 12px;
                    padding: 30px;
                    margin: 30px 0;
                    border: 2px solid #e2e8f0;
                    position: relative;
                }
                .message-box:before {
                    content: '📝';
                    position: absolute;
                    top: -15px;
                    left: 30px;
                    background: #ffffff;
                    padding: 0 10px;
                    font-size: 20px;
                }
                @media (max-width: 600px) {
                    .info-grid {
                        grid-template-columns: 1fr;
                    }
                    .content {
                        padding: 30px 20px;
                    }
                    .header {
                        padding: 40px 20px;
                    }
                    .ticket-id {
                        font-size: 22px;
                        padding: 10px 20px;
                    }
                    .steps-box,
                    .contact-info {
                        padding: 25px;
                    }
                }
            </style>
        </head>
        <body>
            <div class='email-container'>
                <div class='header'>
                    <div style='font-size: 48px; margin-bottom: 20px;'>⚠️</div>
                    <h1>New Support Ticket Alert</h1>
                    <p>Kago HC CRM Support System</p>
                    <div class='ticket-id'>#$ticketId</div>
                </div>
                
                <div class='content'>
                    <div class='section'>
                        <h2>👤 Customer Information</h2>
                        <div class='info-grid'>
                            <div class='info-item'>
                                <span class='label'>Full Name</span>
                                <span class='value'>{$data['full_name']}</span>
                            </div>
                            <div class='info-item'>
                                <span class='label'>Company</span>
                                <span class='value'>" . ($data['company_name'] ?: 'Not provided') . "</span>
                            </div>
                            <div class='info-item'>
                                <span class='label'>CRM User ID</span>
                                <span class='value'>{$data['crm_user_id']}</span>
                            </div>
                            <div class='info-item'>
                                <span class='label'>Contact Email</span>
                                <span class='value'>{$data['email']}</span>
                            </div>
                            <div class='info-item'>
                                <span class='label'>Contact Phone</span>
                                <span class='value'>" . ($data['phone'] ?: 'Not provided') . "</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class='section'>
                        <h2>⚠️ Issue Details</h2>
                        <div class='info-grid'>
                            <div class='info-item'>
                                <span class='label'>Issue Category</span>
                                <span class='value'>{$data['issue_category']}</span>
                            </div>
                            <div class='info-item'>
                                <span class='label'>Urgency Level</span>
                                <div style='margin-top: 10px;'><span class='urgency-badge'>" . ucfirst($data['urgency']) . " Priority</span></div>
                            </div>
                            <div class='info-item'>
                                <span class='label'>Issue Title</span>
                                <span class='value'>{$data['issue_title']}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class='section'>
                        <h3>📋 Issue Description</h3>
                        <div class='description-box'>
                            " . nl2br(htmlspecialchars($data['description'])) . "
                        </div>
                    </div>
                    
                    " . ($data['expected_vs_actual'] ? "
                    <div class='section'>
                        <h3>🎯 Expected vs Actual Behavior</h3>
                        <div class='description-box'>
                            " . nl2br(htmlspecialchars($data['expected_vs_actual'])) . "
                        </div>
                    </div>
                    " : "") . "
                    
                    <div class='section'>
                        <h2>💻 System Information</h2>
                        <div class='info-grid'>
                            <div class='info-item'>
                                <span class='label'>CRM Version</span>
                                <span class='value'>" . ($data['crm_version'] ?: 'Not provided') . "</span>
                            </div>
                            <div class='info-item'>
                                <span class='label'>Browser</span>
                                <span class='value'>" . ($data['browser'] ?: 'Not provided') . "</span>
                            </div>
                            <div class='info-item'>
                                <span class='label'>Operating System</span>
                                <span class='value'>" . ($data['operating_system'] ?: 'Not provided') . "</span>
                            </div>
                            <div class='info-item'>
                                <span class='label'>Submission Time</span>
                                <span class='value'>" . date('Y-m-d H:i:s') . "</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class='steps-box'>
                        <h3>📈 Next Steps & Response Time</h3>
                        <ol>
                            <li><strong>✅ Ticket Logged:</strong> This ticket has been logged in our support system</li>
                            <li><strong>⏰ Review Process:</strong> A support technician will review your request</li>
                            <li><strong>📧 Email Updates:</strong> You will receive regular progress updates</li>
                            <li><strong>⏱️ Response Time:</strong> Average response: <strong>2-4 business hours</strong></li>
                            <li><strong>📞 Urgent Support:</strong> Available at +27 11 456 7890</li>
                        </ol>
                    </div>
                    
                    " . ($data['urgency'] == 'high' ? "
                    <div class='contact-info'>
                        <h3>🚨 High Priority Issue - Urgent Attention Required</h3>
                        <p>This ticket has been marked as <strong style='color: #dc2626;'>High Priority</strong>. Our team will prioritize your request immediately.</p>
                        <div class='icon-item'>
                            <div class='icon'>📞</div>
                            <div><strong>Emergency Support:</strong> +27 11 456 7890 (24/7)</div>
                        </div>
                        <div class='icon-item'>
                            <div class='icon'>💬</div>
                            <div><strong>Live Chat:</strong> Available on support portal</div>
                        </div>
                        <div class='icon-item'>
                            <div class='icon'>📧</div>
                            <div><strong>Email:</strong> support@tngsolutions.co.za</div>
                        </div>
                    </div>
                    " : "") . "
                    
                    <div class='message-box'>
                        <p style='margin: 0; font-size: 16px; color: #475569;'>
                            <strong>Note:</strong> This is an automated message from Kago HC CRM Support System. 
                            Please ensure to include the Ticket ID <strong>#$ticketId</strong> in all communications.
                        </p>
                    </div>
                </div>
                
                <div class='footer'>
                    <p style='margin: 0 0 20px; font-size: 16px; opacity: 0.9;'>This is an automated message from Kago HC CRM Support System.</p>
                    <p style='margin: 0 0 20px;'>Please do not reply to this email. For additional support:</p>
                    <p style='margin: 0 0 30px;'>
                        📧 <a href='mailto:support@tngsolutions.co.za'>support@tngsolutions.co.za</a> | 
                        🌐 <a href='https://tngsolutions.co.za'>tngsolutions.co.za</a>
                    </p>
                    <p style='margin: 0; opacity: 0.8; font-size: 13px;'>
                        © " . date('Y') . " TNG Solutions. All rights reserved. | Ticket ID: $ticketId
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
    } else {
        // Auto-response to user (User confirmation email)
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Support Ticket Confirmation #$ticketId - Kago HC CRM</title>
            <style>
                body { 
                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; 
                    line-height: 1.6; 
                    color: #333333; 
                    margin: 0;
                    padding: 0;
                    background-color: #f8fafc;
                }
                .email-container { 
                    max-width: 700px; 
                    margin: 0 auto; 
                    background: white;
                    border-radius: 16px;
                    overflow: hidden;
                    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
                }
                .header { 
                    background: linear-gradient(135deg, #000000 0%, #1a1a1a 100%);
                    color: white; 
                    padding: 60px 40px;
                    text-align: center;
                }
                .logo {
                    width: 140px;
                    height: auto;
                    margin: 0 auto 25px;
                    display: block;
                }
                .header h1 {
                    margin: 0;
                    font-size: 36px;
                    font-weight: 800;
                    letter-spacing: -0.5px;
                    color: #ffffff;
                }
                .header p {
                    margin: 15px 0 0;
                    opacity: 0.9;
                    font-size: 20px;
                    color: #cccccc;
                }
                .confirmation-icon {
                    font-size: 72px;
                    margin: 30px 0;
                    display: block;
                }
                .ticket-id { 
                    font-size: 32px; 
                    font-weight: bold; 
                    background: rgba(255,255,255,0.15); 
                    padding: 15px 40px; 
                    border-radius: 40px; 
                    display: inline-block; 
                    margin: 25px 0;
                    color: #ffffff;
                    letter-spacing: 1px;
                    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
                }
                .content { 
                    padding: 60px 40px; 
                    text-align: center;
                }
                .greeting {
                    font-size: 24px;
                    color: #000000;
                    margin-bottom: 30px;
                    font-weight: 600;
                }
                .success-message {
                    background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
                    padding: 40px;
                    border-radius: 16px;
                    border: 3px solid #86efac;
                    margin-bottom: 50px;
                    position: relative;
                    overflow: hidden;
                }
                .success-message:before {
                    content: '';
                    position: absolute;
                    top: 0;
                    right: 0;
                    width: 150px;
                    height: 150px;
                    background: rgba(134, 239, 172, 0.2);
                    border-radius: 0 0 0 100%;
                }
                .urgency-badge { 
                    display: inline-block; 
                    padding: 12px 28px; 
                    border-radius: 40px; 
                    font-size: 16px; 
                    font-weight: 700; 
                    background: $urgencyBg; 
                    color: $urgencyColor;
                    border: 3px solid rgba(0,0,0,0.1);
                    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
                    margin: 25px 0;
                }
                .ticket-info {
                    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
                    padding: 30px;
                    border-radius: 12px;
                    margin: 40px 0;
                    border: 2px solid #e2e8f0;
                    display: inline-block;
                    text-align: left;
                }
                .ticket-info div {
                    margin-bottom: 15px;
                    font-size: 17px;
                }
                .ticket-info strong {
                    color: #000000;
                }
                .steps-box { 
                    background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); 
                    padding: 40px; 
                    border-radius: 16px; 
                    border-left: 6px solid #000000;
                    margin: 50px 0;
                    text-align: left;
                    position: relative;
                    overflow: hidden;
                }
                .steps-box:before {
                    content: '';
                    position: absolute;
                    top: -50px;
                    left: -50px;
                    width: 200px;
                    height: 200px;
                    background: rgba(0, 0, 0, 0.03);
                    border-radius: 50%;
                }
                .steps-box h2 { 
                    color: #000000;
                    margin-top: 0;
                    font-size: 28px;
                    font-weight: 800;
                    position: relative;
                    z-index: 1;
                    text-align: left;
                    padding-bottom: 15px;
                }
                .steps-box h2:after {
                    content: '';
                    position: absolute;
                    left: 0;
                    bottom: 0;
                    width: 60px;
                    height: 4px;
                    background: linear-gradient(135deg, #000000 0%, #333333 100%);
                    border-radius: 2px;
                }
                .steps-box ol { 
                    margin: 30px 0 0 0; 
                    padding-left: 25px;
                    position: relative;
                    z-index: 1;
                }
                .steps-box li { 
                    margin-bottom: 20px;
                    color: #334155;
                    font-size: 18px;
                    line-height: 1.7;
                    padding-left: 10px;
                }
                .steps-box li strong {
                    color: #000000;
                }
                .contact-info { 
                    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); 
                    padding: 40px; 
                    border-radius: 16px; 
                    border-left: 6px solid #000000;
                    margin: 50px 0;
                    text-align: left;
                    position: relative;
                    overflow: hidden;
                }
                .contact-info:before {
                    content: '';
                    position: absolute;
                    top: -30px;
                    right: -30px;
                    width: 150px;
                    height: 150px;
                    background: rgba(255, 255, 255, 0.2);
                    border-radius: 50%;
                }
                .contact-info h2 { 
                    color: #000000; 
                    margin-top: 0;
                    font-size: 28px;
                    font-weight: 800;
                    position: relative;
                    z-index: 1;
                    padding-bottom: 15px;
                }
                .contact-info h2:after {
                    content: '';
                    position: absolute;
                    left: 0;
                    bottom: 0;
                    width: 60px;
                    height: 4px;
                    background: linear-gradient(135deg, #000000 0%, #333333 100%);
                    border-radius: 2px;
                }
                .contact-info ul { 
                    margin: 25px 0 0 0; 
                    padding-left: 25px;
                    position: relative;
                    z-index: 1;
                }
                .contact-info li { 
                    margin-bottom: 20px;
                    font-size: 18px;
                    color: #374151;
                    line-height: 1.7;
                }
                .contact-info strong {
                    color: #000000;
                }
                .footer { 
                    background: #000000; 
                    padding: 60px 40px; 
                    text-align: center; 
                    color: #ffffff; 
                    font-size: 15px; 
                    border-top: 2px solid #333333;
                    position: relative;
                    overflow: hidden;
                }
                .footer:before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: 0;
                    right: 0;
                    height: 1px;
                    background: linear-gradient(90deg, transparent, #ffffff, transparent);
                }
                .footer a { 
                    color: #ffffff; 
                    text-decoration: none;
                    font-weight: 600;
                    transition: color 0.3s ease;
                }
                .footer a:hover { 
                    color: #cccccc; 
                    text-decoration: underline;
                }
                .signature {
                    margin: 50px 0;
                    font-size: 20px;
                    color: #000000;
                    font-weight: 600;
                }
                .cta-button {
                    display: inline-block;
                    background: #000000;
                    color: white;
                    padding: 18px 36px;
                    text-decoration: none;
                    border-radius: 12px;
                    font-weight: 700;
                    font-size: 18px;
                    margin: 30px 0;
                    transition: all 0.3s ease;
                    border: 3px solid #000000;
                    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
                }
                .cta-button:hover {
                    background: transparent;
                    color: #000000;
                    transform: translateY(-3px);
                }
                @media (max-width: 600px) {
                    .content {
                        padding: 40px 20px;
                    }
                    .header {
                        padding: 40px 20px;
                    }
                    .ticket-id {
                        font-size: 24px;
                        padding: 12px 24px;
                    }
                    .success-message,
                    .steps-box,
                    .contact-info {
                        padding: 25px;
                    }
                }
            </style>
        </head>
        <body>
            <div class='email-container'>
                <div class='header'>
                    <div class='confirmation-icon'>✅</div>
                    <h1>Support Ticket Confirmation</h1>
                    <p>Thank you for contacting Kago HC CRM Support</p>
                    <div class='ticket-id'>#$ticketId</div>
                </div>
                
                <div class='content'>
                    <div class='greeting'>
                        Dear <strong>{$data['full_name']}</strong>,
                    </div>
                    
                    <div class='success-message'>
                        <p style='font-size: 20px; margin: 0; color: #166534;'>
                            We have received your support request and it has been logged in our system.
                        </p>
                        
                        <div style='margin: 25px 0;'>
                            <div><strong>Issue:</strong> {$data['issue_title']}</div>
                            <div><strong>Category:</strong> {$data['issue_category']}</div>
                        </div>
                        
                        <div style='margin: 30px 0;'>
                            <span class='urgency-badge'>" . ucfirst($data['urgency']) . " Priority</span>
                        </div>
                    </div>
                    
                    <div class='ticket-info'>
                        <div><strong>📋 Ticket ID:</strong> $ticketId</div>
                        <div><strong>👤 CRM User ID:</strong> {$data['crm_user_id']}</div>
                        <div><strong>📅 Submitted:</strong> " . date('F j, Y, g:i a') . "</div>
                        <div><strong>⏱️ Response Time:</strong> 2-4 business hours</div>
                    </div>
                    
                    <div class='steps-box'>
                        <h2>📈 What Happens Next?</h2>
                        <ol>
                            <li><strong>✅ Ticket Assignment:</strong> Your ticket has been assigned to our support team</li>
                            <li><strong>⏰ Technical Review:</strong> A specialist will review your request within <strong>2-4 business hours</strong></li>
                            <li><strong>📧 Email Updates:</strong> You'll receive regular progress updates via email</li>
                            <li><strong>🔄 Additional Info:</strong> We'll contact you if more information is needed</li>
                            <li><strong>🔍 Ticket Tracking:</strong> Use the reference number above to track progress</li>
                        </ol>
                    </div>
                    
                    " . ($data['urgency'] == 'high' ? "
                    <div class='contact-info'>
                        <h2>🚨 Urgent Issue - Immediate Attention</h2>
                        <p style='font-size: 18px;'>Your ticket has been marked as <strong style='color: #dc2626;'>High Priority</strong>. Our team will prioritize your request.</p>
                        <p style='font-size: 18px; margin-top: 20px;'>For immediate assistance while you wait:</p>
                        <ul>
                            <li><strong>📞 Emergency Hotline:</strong> +27 11 456 7890 (24/7 Available)</li>
                            <li><strong>💬 Live Chat Support:</strong> Available on our support portal</li>
                            <li><strong>📧 Email:</strong> support@tngsolutions.co.za</li>
                        </ul>
                    </div>
                    " : "
                    <div class='contact-info'>
                        <h2>📞 Need Immediate Help?</h2>
                        <p style='font-size: 18px;'>For urgent issues affecting business operations:</p>
                        <ul>
                            <li><strong>📞 Emergency Line:</strong> +27 11 456 7890 (24/7 Support)</li>
                            <li><strong>📧 Email Support:</strong> support@tngsolutions.co.za</li>
                            <li><strong>💬 Live Chat:</strong> Available on support portal</li>
                            <li><strong>🌐 Website:</strong> <a href='https://tngsolutions.co.za' style='color: #000000; text-decoration: underline;'>tngsolutions.co.za</a></li>
                        </ul>
                    </div>
                    ") . "
                    
                    <div class='signature'>
                        Thank you for choosing Kago HC CRM.<br>
                        We appreciate your business and will work diligently to resolve your issue.
                    </div>
                    
                    <div style='font-size: 20px; color: #000000; font-weight: 600; margin: 40px 0;'>
                        Sincerely,<br>The TNG Solutions Support Team
                    </div>
                    
                    <a href='https://tngsolutions.co.za/support' class='cta-button'>Visit Support Portal</a>
                </div>
                
                <div class='footer'>
                    <p style='margin: 0 0 20px; font-size: 16px; opacity: 0.9;'>This is an automated confirmation email. Please do not reply to this message.</p>
                    <p style='margin: 0 0 20px;'>For additional inquiries, please contact:</p>
                    <p style='margin: 0 0 30px;'>
                        📧 <a href='mailto:support@tngsolutions.co.za'>support@tngsolutions.co.za</a> | 
                        🌐 <a href='https://tngsolutions.co.za'>tngsolutions.co.za</a>
                    </p>
                    <p style='margin: 0; opacity: 0.8; font-size: 14px;'>
                        © " . date('Y') . " TNG Solutions. All rights reserved. | Ticket ID: $ticketId
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
}