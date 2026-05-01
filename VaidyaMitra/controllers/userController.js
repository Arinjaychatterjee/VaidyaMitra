const User = require('../models/User');

// Create a new user
exports.createUser = async (req, res) => {
    try {
        const { name, healthId, aadharNumber } = req.body;
        const newUser = new User({ name, healthId, aadharNumber });
        await newUser.save();
        res.status(201).json({ message: 'User created successfully', user: newUser });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
};

// Get user details by Health ID
exports.getUserByHealthId = async (req, res) => {
    try {
        const { healthId } = req.params;
        const user = await User.findOne({ healthId });
        if (!user) {
            return res.status(404).json({ message: 'User not found' });
        }
        res.status(200).json(user);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
};

// Add a new medical report to a user
exports.addReport = async (req, res) => {
    try {
        const { healthId } = req.params;
        const { title, content } = req.body;
        
        const user = await User.findOne({ healthId });
        if (!user) {
            return res.status(404).json({ message: 'User not found' });
        }

        user.reports.push({ title, content });
        await user.save();
        
        res.status(200).json({ message: 'Report added successfully', user });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
};