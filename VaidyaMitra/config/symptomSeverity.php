<?php
/**
 * Symptom Severity Configuration
 * Severity scores range from 1-10, where:
 * 1-3: Low severity (General consultation)
 * 4-6: Medium severity (Urgent attention needed)
 * 7-9: High severity (Immediate attention needed)
 * 10: Critical (Emergency)
 */

$symptomSeverity = [
    // Critical symptoms (Score: 9-10)
    "chest_pain" => 10,
    "difficulty_breathing" => 10,
    "severe_bleeding" => 10,
    "unconscious" => 10,
    "stroke_symptoms" => 10,
    "heart_attack" => 10,
    
    // High severity symptoms (Score: 7-8)
    "high_fever" => 8,
    "severe_headache" => 8,
    "severe_abdominal_pain" => 8,
    "persistent_vomiting" => 7,
    "severe_dehydration" => 7,
    "difficulty_speaking" => 8,
    "sudden_weakness" => 8,
    
    // Medium severity symptoms (Score: 5-6)
    "moderate_fever" => 6,
    "cough" => 4,
    "fatigue" => 4,
    "mild_abdominal_pain" => 5,
    "headache" => 4,
    "nausea" => 4,
    "dizziness" => 5,
    "chest_discomfort" => 6,
    
    // Low severity symptoms (Score: 1-4)
    "mild_cough" => 2,
    "sore_throat" => 3,
    "runny_nose" => 2,
    "body_aches" => 3,
    "mild_fatigue" => 2,
    "sleep_issues" => 3,
    "anxiety" => 3,
    "skin_rash" => 4,
    "joint_pain" => 4,
    "headache_mild" => 2
];

/**
 * Calculate total severity based on symptoms
 */
function calculateSeverity($symptoms) {
    global $symptomSeverity;
    
    if (empty($symptoms)) {
        return 1; // Default low severity
    }
    
    $maxSeverity = 0;
    $totalSeverity = 0;
    $symptomCount = 0;
    
    foreach ($symptoms as $symptom) {
        $key = strtolower(trim($symptom));
        $severity = $symptomSeverity[$key] ?? 3;
        $totalSeverity += $severity;
        if ($severity > $maxSeverity) {
            $maxSeverity = $severity;
        }
        $symptomCount++;
    }
    
    // Calculate average and factor in max severity
    $averageSeverity = $totalSeverity / $symptomCount;
    $finalScore = round(($averageSeverity + $maxSeverity) / 2);
    
    return min(10, max(1, $finalScore));
}

/**
 * Get severity label
 */
function getSeverityLabel($score) {
    if ($score >= 9) return ["label" => "Critical", "color" => "#dc2626", "priority" => 1];
    if ($score >= 7) return ["label" => "High", "color" => "#ea580c", "priority" => 2];
    if ($score >= 5) return ["label" => "Medium", "color" => "#ca8a04", "priority" => 3];
    if ($score >= 3) return ["label" => "Low", "color" => "#16a34a", "priority" => 4];
    return ["label" => "Minimal", "color" => "#2563eb", "priority" => 5];
}

/**
 * Get all available symptoms
 */
function getAvailableSymptoms() {
    global $symptomSeverity;
    return array_keys($symptomSeverity);
}