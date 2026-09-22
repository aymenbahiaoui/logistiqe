import Navbar from "../components/Navbar";
import Hero from "../components/Hero";
import About from "../components/About";
import Challenge from "../components/Challenge";
import Vision from "../components/Vision";
import Modules from "../components/Modules";
import Transportation from "../components/Transportation";
import AIAgents from "../components/AIAgents";
import Architecture from "../components/Architecture";
import AI from "../components/AI";
import Benefits from "../components/Benefits";
import Customers from "../components/Customers";
import BusinessModel from "../components/BusinessModel";
import Roadmap from "../components/Roadmap";
import Partnership from "../components/Partnership";
import Ambition from "../components/Ambition";

export default function Welcome() {
  return (
    <div className="min-h-screen bg-white dark:bg-navy-950 transition-colors duration-300">
      <Navbar />
      <main>
        <Hero />
        <About />
        <Challenge />
        <Vision />
        <Modules />
        <Transportation />
        <AIAgents />
        <Architecture />
        <AI />
        <Benefits />
        <Customers />
        <BusinessModel />
        <Roadmap />
        <Partnership />
        <Ambition />
      </main>
    </div>
  );
}
