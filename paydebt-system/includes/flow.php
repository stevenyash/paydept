<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Education Financing Process Flowchart</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            width: 100%;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin: 20px;
        }
        
        header {
            background: #1F3A44;
            color: white;
            padding: 25px;
            text-align: center;
        }
        
        h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .flowchart {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            padding: 30px;
            gap: 20px;
        }
        
        .step {
            width: 220px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            padding: 25px 20px;
            text-align: center;
            position: relative;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .step:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }
        
        .step-number {
            position: absolute;
            top: -15px;
            left: -15px;
            width: 40px;
            height: 40px;
            background: #009688;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
            box-shadow: 0 3px 10px rgba(0, 150, 136, 0.3);
        }
        
        .step-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: #1F3A44;
        }
        
        .step-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #1F3A44;
        }
        
        .step-description {
            font-size: 0.95rem;
            color: #555;
            line-height: 1.5;
        }
        
        .connector {
            display: flex;
            align-items: center;
            color: #009688;
            font-size: 1.5rem;
            margin: 0 5px;
        }
        
        .row {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            width: 100%;
        }
        
        .notes {
            background: #f9f9f9;
            border-left: 4px solid #009688;
            padding: 20px;
            margin: 30px;
            border-radius: 0 8px 8px 0;
        }
        
        .notes h3 {
            color: #1F3A44;
            margin-bottom: 10px;
        }
        
        .notes p {
            color: #555;
            line-height: 1.6;
        }
        
        @media (max-width: 992px) {
            .connector {
                transform: rotate(90deg);
                margin: 10px 0;
                width: 100%;
                justify-content: center;
            }
            
            .row {
                flex-direction: column;
            }
        }
        
        @media (max-width: 576px) {
            .step {
                width: 100%;
                max-width: 300px;
            }
            
            header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Education Financing Process</h1>
            <p class="subtitle">A seamless journey from application to repayment</p>
        </header>
        
        <div class="flowchart">
            <div class="row">
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h3 class="step-title">Apply for Financing</h3>
                    <p class="step-description">Parents complete a simple application with student and school details.</p>
                </div>
                
                <div class="connector">
                    <i class="fas fa-arrow-right"></i>
                </div>
                
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3 class="step-title">Review & Approval</h3>
                    <p class="step-description">MFIs review applications and approve qualified candidates within 48 hours.</p>
                </div>
                
                <div class="connector">
                    <i class="fas fa-arrow-right"></i>
                </div>
                
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-icon">
                        <i class="fas fa-money-check-alt"></i>
                    </div>
                    <h3 class="step-title">Direct Disbursement</h3>
                    <p class="step-description">Funds are sent directly to the school, ensuring proper utilization.</p>
                </div>
                
                <div class="connector">
                    <i class="fas fa-arrow-right"></i>
                </div>
                
                <div class="step">
                    <div class="step-number">4</div>
                    <div class="step-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <h3 class="step-title">Flexible Repayment</h3>
                    <p class="step-description">Parents repay in manageable installments over an agreed period.</p>
                </div>
            </div>
        </div>
        
        <div class="notes">
            <h3>How It Benefits Everyone</h3>
            <p>This process creates a win-win situation: students continue their education without interruption, schools receive timely payments, parents get flexible payment options, and MFIs can disburse educational loans with confidence.</p>
        </div>
    </div>
</body>
</html>