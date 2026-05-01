const mongoose = require('mongoose');

const userSchema = new mongoose.Schema({
    name: { type: String, required: true },
    healthId: { type: String, required: true, unique: true },
    aadharNumber: { type: String, required: true, unique: true },
    reports: [{
        title: String,
        content: String,
        date: { type: Date, default: Date.now }
    }],
    timestamp: { type: Date, default: Date.now }
});

module.exports = mongoose.model('User', userSchema);