<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Payroll Slip - {{ $payroll->payroll_number }}</title>
    <style>
        @page {
            margin: 20px;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.4;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #4f46e5;
            padding-bottom: 20px;
        }
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #4f46e5;
            margin-bottom: 5px;
        }
        .company-info {
            font-size: 11px;
            color: #666;
        }
        .title {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
            color: #333;
        }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            font-weight: bold;
            font-size: 14px;
            color: #4f46e5;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid #e5e7eb;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }
        .info-item {
            margin-bottom: 8px;
        }
        .info-label {
            font-weight: bold;
            color: #666;
            font-size: 11px;
        }
        .info-value {
            color: #333;
            font-size: 12px;
        }
        .salary-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        .salary-table th {
            background-color: #f3f4f6;
            padding: 8px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #e5e7eb;
            font-size: 11px;
        }
        .salary-table td {
            padding: 8px;
            border: 1px solid #e5e7eb;
            font-size: 11px;
        }
        .salary-table .amount {
            text-align: right;
            font-family: 'Courier New', monospace;
        }
        .total-row {
            font-weight: bold;
            background-color: #f0f9ff;
        }
        .net-salary {
            background-color: #dcfce7 !important;
            font-weight: bold;
            font-size: 14px;
        }
        .signature-section {
            margin-top: 40px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
        }
        .signature-box {
            text-align: center;
        }
        .signature-line {
            border-top: 1px solid #333;
            width: 200px;
            margin: 40px auto 10px;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #999;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
        }
        .status-paid {
            background-color: #dcfce7;
            color: #166534;
        }
        .status-approved {
            background-color: #dbeafe;
            color: #1e40af;
        }
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="company-name">{{ $company['name'] }}</div>
            <div class="company-info">
                {{ $company['address'] }} | Telp: {{ $company['phone'] }}<br>
                Email: {{ $company['email'] }} | Website: {{ $company['website'] }}
            </div>
        </div>

        <!-- Title -->
        <div class="title">PAYROLL SLIP</div>

        <!-- Payroll Info -->
        <div class="section">
            <div class="section-title">Payroll Information</div>
            <div class="info-grid">
                <div>
                    <div class="info-item">
                        <div class="info-label">Payroll Number</div>
                        <div class="info-value">{{ $payroll->payroll_number }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Period</div>
                        <div class="info-value">
                            {{ \Carbon\Carbon::parse($payroll->period_start)->format('d F Y') }} - 
                            {{ \Carbon\Carbon::parse($payroll->period_end)->format('d F Y') }}
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Payment Date</div>
                        <div class="info-value">
                            @if($payroll->payment_date)
                                {{ \Carbon\Carbon::parse($payroll->payment_date)->format('d F Y') }}
                            @else
                                -
                            @endif
                        </div>
                    </div>
                </div>
                <div>
                    <div class="info-item">
                        <div class="info-label">Status</div>
                        <div class="info-value">
                            <span class="status-badge status-{{ $payroll->status }}">
                                {{ strtoupper($payroll->status) }}
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Generated On</div>
                        <div class="info-value">{{ $generated_at }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Employee Info -->
        <div class="section">
            <div class="section-title">Employee Information</div>
            <div class="info-grid">
                <div>
                    <div class="info-item">
                        <div class="info-label">Employee Name</div>
                        <div class="info-value">{{ $employee['name'] }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Employee Number</div>
                        <div class="info-value">{{ $employee['employee_number'] }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Join Date</div>
                        <div class="info-value">{{ $employee['join_date'] }}</div>
                    </div>
                </div>
                <div>
                    <div class="info-item">
                        <div class="info-label">Position</div>
                        <div class="info-value">{{ $employee['position'] }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Department</div>
                        <div class="info-value">{{ $employee['department'] }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Salary Breakdown -->
        <div class="section">
            <div class="section-title">Salary Breakdown</div>
            
            <!-- Income -->
            <table class="salary-table">
                <thead>
                    <tr>
                        <th colspan="2">INCOME</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Basic Salary</td>
                        <td class="amount">Rp {{ number_format($payroll->basic_salary, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>Allowances</td>
                        <td class="amount">Rp {{ number_format($payroll->allowances, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>Overtime Pay</td>
                        <td class="amount">Rp {{ number_format($payroll->overtime_pay, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>Bonus & Incentives</td>
                        <td class="amount">Rp {{ number_format($payroll->bonus, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="total-row">
                        <td><strong>TOTAL INCOME</strong></td>
                        <td class="amount"><strong>Rp {{ number_format($payroll->total_income, 0, ',', '.') }}</strong></td>
                    </tr>
                </tbody>
            </table>

            <!-- Deductions -->
            <table class="salary-table">
                <thead>
                    <tr>
                        <th colspan="2">DEDUCTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Tax (PPh 21)</td>
                        <td class="amount">Rp {{ number_format($payroll->tax, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>Insurance (BPJS)</td>
                        <td class="amount">Rp {{ number_format($payroll->insurance, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>Other Deductions</td>
                        <td class="amount">Rp {{ number_format($payroll->deductions, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="total-row">
                        <td><strong>TOTAL DEDUCTIONS</strong></td>
                        <td class="amount"><strong>Rp {{ number_format($payroll->total_deductions, 0, ',', '.') }}</strong></td>
                    </tr>
                </tbody>
            </table>

            <!-- Net Salary -->
            <table class="salary-table">
                <tbody>
                    <tr class="net-salary">
                        <td><strong>NET SALARY (TAKE HOME PAY)</strong></td>
                        <td class="amount"><strong>Rp {{ number_format($payroll->net_salary, 0, ',', '.') }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Notes -->
        @if($payroll->notes)
        <div class="section">
            <div class="section-title">Notes</div>
            <div style="background-color: #f9fafb; padding: 10px; border-radius: 5px; font-size: 11px;">
                {{ $payroll->notes }}
            </div>
        </div>
        @endif

        <!-- Signatures -->
        <div class="signature-section">
            <div class="signature-box">
                <div>Employee's Signature</div>
                <div class="signature-line"></div>
                <div style="margin-top: 5px; font-size: 11px;">
                    {{ $employee['name'] }}<br>
                    {{ \Carbon\Carbon::now()->format('d F Y') }}
                </div>
            </div>
            <div class="signature-box">
                <div>Authorized Signature</div>
                <div class="signature-line"></div>
                <div style="margin-top: 5px; font-size: 11px;">
                    Finance Department<br>
                    {{ $company['name'] }}<br>
                    {{ \Carbon\Carbon::now()->format('d F Y') }}
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div>This is a computer-generated document. No signature is required.</div>
            <div>Confidential Document - For Employee Use Only</div>
            <div>Page 1 of 1</div>
        </div>
    </div>
</body>
</html>