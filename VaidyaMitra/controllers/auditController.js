const Audit = require('../models/Audit');

// Log a doctor accessing patient data
exports.logAccess = async (req, res) => {
    try {
        const { doctorName, patientHealthId, dataAccessed } = req.body;
        const newLog = new Audit({ doctorName, patientHealthId, dataAccessed });
        await newLog.save();
        res.status(201).json({ message: 'Access logged successfully', audit: newLog });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
};

// Get audit logs (optionally filter by patient health ID)
exports.getAuditLogs = async (req, res) => {
    try {
        const { healthId } = req.query; // Check if healthId is provided as a query parameter
        const query = healthId ? { patientHealthId: healthId } : {};
        const logs = await Audit.find(query).sort({ timestamp: -1 });
        res.status(200).json(logs);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
};
