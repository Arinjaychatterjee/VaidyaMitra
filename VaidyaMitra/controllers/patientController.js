const Patient = require('../models/Patient');
const { calculateSeverity, getSeverityLabel } = require('../config/symptomSeverity');

// Register a new patient entry (Triage / Booking)
exports.registerPatient = async (req, res) => {
    try {
        const { healthId, symptoms, specialistAssigned } = req.body;
        
        // Calculate severity based on symptoms
        const severityScore = calculateSeverity(symptoms);
        const severityInfo = getSeverityLabel(severityScore);
        
        const newPatient = new Patient({
            healthId,
            symptoms,
            severityScore,
            severityLabel: severityInfo.label,
            specialistAssigned
        });
        
        await newPatient.save();
        res.status(201).json({ 
            message: 'Patient entry registered successfully', 
            patient: newPatient,
            severity: severityInfo
        });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
};

// Get all visit history for a specific patient
exports.getPatientHistory = async (req, res) => {
    try {
        const { healthId } = req.params;
        const history = await Patient.find({ healthId }).sort({ timestamp: -1 }); // Sort by newest first
        res.status(200).json(history);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
};

// Calculate severity based on symptoms (without saving)
exports.calculatePatientSeverity = async (req, res) => {
    try {
        const { symptoms } = req.body;
        
        if (!symptoms || !Array.isArray(symptoms)) {
            return res.status(400).json({ error: 'Symptoms array is required' });
        }
        
        const severityScore = calculateSeverity(symptoms);
        const severityInfo = getSeverityLabel(severityScore);
        
        res.status(200).json({
            symptoms,
            severityScore,
            severity: severityInfo,
            message: 'Severity calculated based on provided symptoms'
        });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
};

// Add a report to an existing patient entry
exports.addPatientReport = async (req, res) => {
    try {
        const { patientId } = req.params;
        const { reportType, reportUrl, description } = req.body;
        
        const patient = await Patient.findById(patientId);
        
        if (!patient) {
            return res.status(404).json({ error: 'Patient not found' });
        }
        
        const newReport = {
            reportId: `RPT-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`,
            reportType,
            reportUrl,
            description,
            uploadedAt: new Date()
        };
        
        patient.reports.push(newReport);
        await patient.save();
        
        res.status(201).json({ 
            message: 'Report added successfully', 
            report: newReport 
        });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
};

// Get all reports for a patient entry
exports.getPatientReports = async (req, res) => {
    try {
        const { patientId } = req.params;
        
        const patient = await Patient.findById(patientId);
        
        if (!patient) {
            return res.status(404).json({ error: 'Patient not found' });
        }
        
        res.status(200).json({ 
            patientId: patient._id,
            reports: patient.reports 
        });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
};

// Delete a report from a patient entry
exports.deletePatientReport = async (req, res) => {
    try {
        const { patientId, reportId } = req.params;
        
        const patient = await Patient.findById(patientId);
        
        if (!patient) {
            return res.status(404).json({ error: 'Patient not found' });
        }
        
        const reportIndex = patient.reports.findIndex(r => r.reportId === reportId);
        
        if (reportIndex === -1) {
            return res.status(404).json({ error: 'Report not found' });
        }
        
        patient.reports.splice(reportIndex, 1);
        await patient.save();
        
        res.status(200).json({ message: 'Report deleted successfully' });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
};
