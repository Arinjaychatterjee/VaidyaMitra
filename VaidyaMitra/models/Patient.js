const mongoose = require('mongoose');

const patientSchema = new mongoose.Schema({
    healthId: { type: String, required: true, ref: 'User' },
    symptoms: [{ type: String }],
    severityScore: { type: Number, required: true },
    severityLabel: { type: String },
    specialistAssigned: { type: String, required: true },
    reports: [{
        reportId: { type: String },
        reportType: { type: String },
        reportUrl: { type: String },
        description: { type: String },
        uploadedAt: { type: Date, default: Date.now }
    }],
    timestamp: { type: Date, default: Date.now }
});

module.exports = mongoose.model('Patient', patientSchema);