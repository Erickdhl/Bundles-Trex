import { Row, Label, Input, Actions, Button } from './ui.jsx';

export default function Step1({ formData, setFormData, onNext }) {
  return (
    <>
      <Row>
        <Label>Nombre</Label>
        <Input
          value={formData.nombre}
          onChange={(e) => setFormData(f => ({ ...f, nombre: e.target.value }))}
          placeholder="Tu nombre"
        />
      </Row>
      <Row>
        <Label>Email</Label>
        <Input
          type="email"
          value={formData.email}
          onChange={(e) => setFormData(f => ({ ...f, email: e.target.value }))}
          placeholder="correo@ejemplo.com"
        />
      </Row>

      <Actions>
        <Button variant="secondary" onClick={onNext}>Next</Button>
      </Actions>
    </>
  );
}
