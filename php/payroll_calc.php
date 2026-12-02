<?php
/**
 * payroll_calc.php - payroll computation for Asheury Rose Hallyu Records.
 *
 * One function, payroll_compute(), is used by BOTH the Gross/Net Income buttons
 * (php/payroll_compute.php) and the Save/Update buttons (pages/payroll.php),
 * so the numbers shown on screen are always the numbers that get saved.
 *
 * ASSUMPTIONS (change them here if your professor wants something different):
 *  - Employees are paid semi-monthly: 2 cut-offs per month (PAY_PERIODS_PER_MONTH).
 *  - The monthly amount used for SSS, PhilHealth and Pag-IBIG is the gross income
 *    for one cut-off x 2.
 *  - SSS, PhilHealth and Pag-IBIG are monthly contributions. One cut-off deducts
 *    the monthly EMPLOYEE share divided by 2.
 *  - Income tax is withholding tax on compensation, annualized: taxable pay for
 *    one cut-off x 24 -> annual tax from the TRAIN table -> divided by 24.
 *  - Taxable pay = gross income - the SSS, PhilHealth and Pag-IBIG deductions.
 *
 * RATES (2026, Philippines):
 *  - SSS:        15% of the Monthly Salary Credit (MSC); the employee pays 5%.
 *                MSC goes from 5,000 to 35,000 in steps of 500.
 *  - PhilHealth: 5% of monthly basic salary, base from 10,000 to 100,000;
 *                the employee pays half (2.5%).
 *  - Pag-IBIG:   employee 2% of monthly pay (1% if 1,500 or below);
 *                the pay used is capped at 10,000 (maximum 200 a month).
 *  - Income tax: TRAIN Law annual table (0% up to 250,000 ... 35% over 8,000,000).
 */

const PAY_PERIODS_PER_MONTH = 2;

const SSS_EMPLOYEE_RATE   = 0.05;
const SSS_MSC_MIN         = 5000;
const SSS_MSC_MAX         = 35000;
const SSS_MSC_STEP        = 500;

const PHILHEALTH_RATE     = 0.05;      // total premium; the employee pays half
const PHILHEALTH_FLOOR    = 10000;
const PHILHEALTH_CEILING  = 100000;

const PAGIBIG_RATE        = 0.02;
const PAGIBIG_LOW_RATE    = 0.01;      // for monthly pay of 1,500 or below
const PAGIBIG_LOW_LIMIT   = 1500;
const PAGIBIG_MAX_SALARY  = 10000;

/** Annual income tax from the TRAIN Law table (2023 onwards). */
function payroll_annual_tax($annual) {
    if ($annual <= 250000)  { return 0.0; }
    if ($annual <= 400000)  { return 0.15 * ($annual - 250000); }
    if ($annual <= 800000)  { return 22500 + 0.20 * ($annual - 400000); }
    if ($annual <= 2000000) { return 102500 + 0.25 * ($annual - 800000); }
    if ($annual <= 8000000) { return 402500 + 0.30 * ($annual - 2000000); }
    return 2202500 + 0.35 * ($annual - 8000000);
}

/** Monthly SSS employee share for a monthly pay. */
function payroll_sss_monthly($monthlyPay) {
    // MSC = pay rounded to the nearest 500 (4,750-5,249.99 -> 5,000), kept between 5,000 and 35,000
    $msc = SSS_MSC_STEP * floor(($monthlyPay + SSS_MSC_STEP / 2) / SSS_MSC_STEP);
    $msc = min(SSS_MSC_MAX, max(SSS_MSC_MIN, $msc));
    return round($msc * SSS_EMPLOYEE_RATE, 2);
}

/** Monthly PhilHealth employee share (half of the 5% premium). */
function payroll_philhealth_monthly($monthlyPay) {
    $base = min(PHILHEALTH_CEILING, max(PHILHEALTH_FLOOR, $monthlyPay));
    return round($base * PHILHEALTH_RATE / 2, 2);
}

/** Monthly Pag-IBIG employee share. */
function payroll_pagibig_monthly($monthlyPay) {
    $rate = ($monthlyPay <= PAGIBIG_LOW_LIMIT) ? PAGIBIG_LOW_RATE : PAGIBIG_RATE;
    return round(min($monthlyPay, PAGIBIG_MAX_SALARY) * $rate, 2);
}

/**
 * Compute a payroll for ONE cut-off.
 * $in keys (numbers, missing = 0): basic_rate, basic_hours, honor_rate, honor_hours,
 *   other_rate, other_hours, sss_loan, pagibig_loan, fs_deposit, fs_loan, salary_loan, other_loans
 * Returns every amount that is shown on the page / saved in the payroll table.
 */
function payroll_compute(array $in) {
    $n = function ($k) use ($in) { return isset($in[$k]) ? (float)$in[$k] : 0.0; };

    $basic = round($n('basic_rate') * $n('basic_hours'), 2);
    $honor = round($n('honor_rate') * $n('honor_hours'), 2);
    $other = round($n('other_rate') * $n('other_hours'), 2);
    $gross = round($basic + $honor + $other, 2);

    $sss = $philhealth = $pagibig = $tax = 0.0;
    if ($gross > 0) {
        $monthly    = $gross * PAY_PERIODS_PER_MONTH;
        $sss        = round(payroll_sss_monthly($monthly)        / PAY_PERIODS_PER_MONTH, 2);
        $philhealth = round(payroll_philhealth_monthly($monthly) / PAY_PERIODS_PER_MONTH, 2);
        $pagibig    = round(payroll_pagibig_monthly($monthly)    / PAY_PERIODS_PER_MONTH, 2);

        $taxable = max(0, $gross - $sss - $philhealth - $pagibig);
        $periods = PAY_PERIODS_PER_MONTH * 12;
        $tax     = round(payroll_annual_tax($taxable * $periods) / $periods, 2);
    }

    $loans = round($n('sss_loan') + $n('pagibig_loan') + $n('fs_deposit')
                 + $n('fs_loan') + $n('salary_loan') + $n('other_loans'), 2);
    $total = round($sss + $philhealth + $pagibig + $tax + $loans, 2);
    $net   = round($gross - $total, 2);

    return [
        'basic_income'      => $basic,
        'honorarium_income' => $honor,
        'other_income'      => $other,
        'gross_income'      => $gross,
        'sss'               => $sss,
        'philhealth'        => $philhealth,
        'pagibig'           => $pagibig,
        'income_tax'        => $tax,
        'other_deductions'  => $loans,
        'total_deductions'  => $total,
        'net_income'        => $net,
    ];
}

/**
 * Read and check the 12 number boxes of the Payroll page (blank = 0).
 * Returns [inputs, null] when everything is fine, or [null, "message"] for the first problem.
 */
function payroll_read_inputs(array $src) {
    // key => [label shown in messages, largest allowed value]
    $rules = [
        'basic_rate'   => ['basic rate per hour',              100000],
        'basic_hours'  => ['basic number of hours per cut-off',   400],
        'honor_rate'   => ['honorarium rate per hour',         100000],
        'honor_hours'  => ['honorarium number of hours per cut-off', 400],
        'other_rate'   => ['other income rate per hour',       100000],
        'other_hours'  => ['other income number of hours per cut-off', 400],
        'sss_loan'     => ['SSS loan',                        1000000],
        'pagibig_loan' => ['Pag-IBIG loan',                   1000000],
        'fs_deposit'   => ['faculty savings deposit',         1000000],
        'fs_loan'      => ['faculty savings loan',            1000000],
        'salary_loan'  => ['salary loan',                     1000000],
        'other_loans'  => ['other loans',                     1000000],
    ];
    $out = [];
    foreach ($rules as $key => $rule) {
        $label = $rule[0];
        $max   = $rule[1];
        $raw   = trim((string)(isset($src[$key]) ? $src[$key] : ''));
        if ($raw === '') { $out[$key] = 0.0; continue; }
        if (preg_match('/^-/', $raw)) { return [null, 'The ' . $label . ' cannot be negative.']; }
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $raw)) { return [null, 'Please enter a valid ' . $label . '.']; }
        $value = (float)$raw;
        if ($value > $max) { return [null, 'The ' . $label . ' cannot be more than ' . number_format($max, 2) . '.']; }
        $out[$key] = $value;
    }
    return [$out, null];
}
