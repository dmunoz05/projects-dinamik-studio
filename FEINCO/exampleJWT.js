/******************* SERVIDOR ******************/

const express = require('express');
const jwt = require('jsonwebtoken');
const bodyParser = require('body-parser');

const app = express();

app.use(bodyParser.json());

const secretKey = 'tu_clave_secreta';

// Ruta para autenticar al usuario y generar un JWT
app.post('/login', (req, res) => {
  // Comprobación de credenciales (simplificado)
  if (req.body.username === 'usuario' && req.body.password === 'contrasena') {
    // Crear un token JWT
    const token = jwt.sign({ username: req.body.username }, secretKey, { expiresIn: '1h' });

    res.json({ token });
  } else {
    res.status(401).json({ message: 'Credenciales inválidas' });
  }
});

// Ruta protegida que requiere un token JWT válido
app.get('/recurso-protegido', (req, res) => {
  // Verificar el token JWT
  const token = req.headers.authorization && req.headers.authorization.split(' ')[1];
  
  if (!token) {
    return res.status(401).json({ message: 'Token no proporcionado' });
  }

  jwt.verify(token, secretKey, (err, decoded) => {
    if (err) {
      return res.status(401).json({ message: 'Token inválido' });
    }

    // El token es válido, puedes acceder al recurso protegido
    res.json({ message: 'Acceso autorizado', usuario: decoded.username });
  });
});

const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
  console.log(`Servidor escuchando en el puerto ${PORT}`);
});




/***************** CLIENTE ************************/



const express = require('express');
const jwt = require('jsonwebtoken');
const bodyParser = require('body-parser');

const app = express();

app.use(bodyParser.json());

const secretKey = 'tu_clave_secreta';

// Ruta para autenticar al usuario y generar un JWT
app.post('/login', (req, res) => {
  // Comprobación de credenciales (simplificado)
  if (req.body.username === 'usuario' && req.body.password === 'contrasena') {
    // Crear un token JWT
    const token = jwt.sign({ username: req.body.username }, secretKey, { expiresIn: '1h' });

    res.json({ token });
  } else {
    res.status(401).json({ message: 'Credenciales inválidas' });
  }
});

// Ruta protegida que requiere un token JWT válido
app.get('/recurso-protegido', (req, res) => {
  // Verificar el token JWT
  const token = req.headers.authorization && req.headers.authorization.split(' ')[1];
  
  if (!token) {
    return res.status(401).json({ message: 'Token no proporcionado' });
  }

  jwt.verify(token, secretKey, (err, decoded) => {
    if (err) {
      return res.status(401).json({ message: 'Token inválido' });
    }

    // El token es válido, puedes acceder al recurso protegido
    res.json({ message: 'Acceso autorizado', usuario: decoded.username });
  });
});

const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
  console.log(`Servidor escuchando en el puerto ${PORT}`);
});












