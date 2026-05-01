const mongoose = require('mongoose');

const auditSchema = new mongoose.Schema({
    doctorName: { type: String, required: true },
    patientHealthId: { type: String, required: true, ref: 'User' },
    dataAccessed: { type: String, required: true },
    timestamp: { type: Date, default: Date.now }
});

module.exports = mongoose.model('Audit', auditSchema);